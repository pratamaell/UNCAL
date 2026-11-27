<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\DeviceDetector;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class StatistikService
{
    private const TYPES = ['wisata' => ['tempat_wisata', 'id_wisata'], 'umkm' => ['umkm', 'id_umkm']];
    private const PERIODS = ['7hari' => '7 days', '30hari' => '30 days', '6bulan' => '6 months'];

    public static function sourceFromReferrer(string $referer, string $host): string
    {
        if ($referer === '') return 'langsung';
        $ref = parse_url($referer);
        if (!$ref || empty($ref['host'])) return 'langsung';
        if (strcasecmp((string)$ref['host'], preg_replace('/:\\d+$/', '', $host)) === 0) {
            $path = (string)($ref['path'] ?? '/');
            return str_starts_with($path, '/jelajah') ? 'jelajah' : 'uncal';
        }
        $domain = mb_strtolower((string)$ref['host']);
        if (preg_match('/google|bing|yahoo|duckduckgo/', $domain)) return 'pencarian';
        if (preg_match('/facebook|instagram|tiktok|twitter|x\.com|whatsapp|youtube|threads/', $domain)) return 'sosial';
        return 'lainnya';
    }

    public function record(string $type, int $id, string $interaction = 'view', string $source = 'langsung'): bool
    {
        if (!isset(self::TYPES[$type]) || !in_array($interaction, ['view','rute_dibuka','telepon','situs','bagikan'], true)) return false;
        if (DeviceDetector::isBot() || Auth::role() === 'admin') return false;
        [$table,$pk] = self::TYPES[$type];
        $db = Database::connection();
        $owner = $db->prepare("SELECT owner_user_id FROM {$table} WHERE {$pk}=:id");
        $owner->execute(['id'=>$id]);
        $ownerId = $owner->fetchColumn();
        if ($ownerId === false || (Auth::id() !== null && (int)$ownerId === Auth::id())) return false;
        $hash = hash('sha256', session_id());

        if ($interaction === 'view') {
            $source = in_array($source, ['langsung','uncal','jelajah','pencarian','sosial','lainnya'], true) ? $source : 'lainnya';
            $db->beginTransaction();
            try {
                $insert = $db->prepare("INSERT INTO listing_view(jenis,target_id,session_hash,sumber) SELECT :type,:id,:hash,:source WHERE NOT EXISTS (SELECT 1 FROM listing_view WHERE jenis=:type_check AND target_id=:id_check AND session_hash=:hash_check AND viewed_at>now()-interval '30 minutes')");
                $insert->execute(['type'=>$type,'id'=>$id,'hash'=>$hash,'source'=>$source,'type_check'=>$type,'id_check'=>$id,'hash_check'=>$hash]);
                if ($insert->rowCount() === 0) { $db->commit(); return false; }
                $db->prepare("UPDATE {$table} SET dilihat_count=dilihat_count+1 WHERE {$pk}=:id")->execute(['id'=>$id]);
                $db->commit();
                return true;
            } catch (\Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        }

        $db->beginTransaction();
        try {
            $insert = $db->prepare("INSERT INTO listing_interaksi(jenis,target_id,session_hash,tipe) SELECT :type,:id,:hash,:action WHERE NOT EXISTS (SELECT 1 FROM listing_interaksi WHERE jenis=:type_check AND target_id=:id_check AND session_hash=:hash_check AND tipe=:action_check AND created_at>now()-interval '30 minutes')");
            $insert->execute(['type'=>$type,'id'=>$id,'hash'=>$hash,'action'=>$interaction,'type_check'=>$type,'id_check'=>$id,'hash_check'=>$hash,'action_check'=>$interaction]);
            if ($insert->rowCount() === 0) { $db->commit(); return false; }
            if ($interaction === 'rute_dibuka') $db->prepare("UPDATE {$table} SET rute_dibuka_count=rute_dibuka_count+1 WHERE {$pk}=:id")->execute(['id'=>$id]);
            $db->commit();
            return true;
        } catch (\Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }

    public function dashboard(string $type, int $id): array
    {
        if (!isset(self::TYPES[$type])) throw new \InvalidArgumentException('Jenis listing tidak valid.');
        [$table,$pk] = self::TYPES[$type];
        $db = Database::connection();
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $today = $now->setTime(0,0);
        $startDay = $today->modify('-6 days');
        $chart = [];
        for ($i=0;$i<7;$i++) $chart[$startDay->modify("+{$i} days")->format('Y-m-d')] = 0;

        $q = $db->prepare("SELECT (viewed_at AT TIME ZONE 'Asia/Jakarta')::date::text hari,COUNT(*) jumlah FROM listing_view WHERE jenis=:type AND target_id=:id AND viewed_at >= :start GROUP BY 1 ORDER BY 1");
        $q->execute(['type'=>$type,'id'=>$id,'start'=>$startDay->format('Y-m-d H:i:sP')]);
        foreach ($q->fetchAll() as $row) if (array_key_exists($row['hari'],$chart)) $chart[$row['hari']] = (int)$row['jumlah'];

        $routeChart=$chart;foreach($routeChart as &$count)$count=0;unset($count);
        $q=$db->prepare("SELECT (created_at AT TIME ZONE 'Asia/Jakarta')::date::text hari,COUNT(*) jumlah FROM listing_interaksi WHERE jenis=:type AND target_id=:id AND tipe='rute_dibuka' AND created_at>=:start GROUP BY 1 ORDER BY 1");
        $q->execute(['type'=>$type,'id'=>$id,'start'=>$startDay->format('Y-m-d H:i:sP')]);
        foreach($q->fetchAll() as $row)if(array_key_exists($row['hari'],$routeChart))$routeChart[$row['hari']]=(int)$row['jumlah'];

        $q=$db->prepare("SELECT COUNT(*) FROM listing_view WHERE jenis=:type AND target_id=:id AND viewed_at>=now()-interval '7 days'");
        $q->execute(['type'=>$type,'id'=>$id]); $week=(int)$q->fetchColumn();
        $q=$db->prepare("SELECT COUNT(*) FROM listing_view WHERE jenis=:type AND target_id=:id AND viewed_at>=now()-interval '14 days' AND viewed_at<now()-interval '7 days'");
        $q->execute(['type'=>$type,'id'=>$id]); $previous=(int)$q->fetchColumn();
        $trend = $previous===0 ? ($week>0?'Baru':'Belum ada data minggu lalu') : (($week>=$previous?'Naik ':'Turun ').number_format(abs(($week-$previous)/$previous*100),1,',','.').'%');

        $q=$db->prepare("SELECT dilihat_count FROM {$table} WHERE {$pk}=:id");$q->execute(['id'=>$id]);$totalViews=(int)$q->fetchColumn();
        $favoriteColumn=$type==='wisata'?'id_wisata':'id_umkm';
        $q=$db->prepare("SELECT COUNT(*) FROM favorit WHERE {$favoriteColumn}=:id");$q->execute(['id'=>$id]);$saved=(int)$q->fetchColumn();
        $q=$db->prepare("SELECT COUNT(*) FROM listing_interaksi WHERE jenis=:type AND target_id=:id AND tipe='rute_dibuka' AND created_at>=now()-interval '7 days'");$q->execute(['type'=>$type,'id'=>$id]);$routes=(int)$q->fetchColumn();
        $rating=$db->prepare("SELECT AVG(rating)::numeric(4,2) FROM ulasan WHERE {$favoriteColumn}=:id AND status='terverifikasi'");$rating->execute(['id'=>$id]);$average=$rating->fetchColumn();
        $q=$db->prepare("SELECT sumber,COUNT(*) jumlah FROM listing_view WHERE jenis=:type AND target_id=:id AND viewed_at>=now()-interval '30 days' GROUP BY sumber ORDER BY jumlah DESC,sumber");$q->execute(['type'=>$type,'id'=>$id]);$sources=$q->fetchAll();
        $ratingChartSql="WITH weeks AS (SELECT generate_series(date_trunc('week',now() AT TIME ZONE 'Asia/Jakarta')-interval '7 weeks',date_trunc('week',now() AT TIME ZONE 'Asia/Jakarta'),interval '1 week') week_start), ratings AS (SELECT date_trunc('week',created_at AT TIME ZONE 'Asia/Jakarta') week_start,AVG(rating)::numeric(4,2) rata_rata,COUNT(*) jumlah FROM ulasan WHERE {$favoriteColumn}=:rating_id AND status='terverifikasi' AND created_at>=now()-interval '8 weeks' GROUP BY 1) SELECT to_char(w.week_start,'YYYY-MM-DD') minggu,r.rata_rata,COALESCE(r.jumlah,0) jumlah FROM weeks w LEFT JOIN ratings r USING(week_start) ORDER BY w.week_start";
        $q=$db->prepare($ratingChartSql);$q->execute(['rating_id'=>$id]);$ratingChart=$q->fetchAll();
        return ['total_views'=>$totalViews,'week'=>$week,'previous'=>$previous,'trend'=>$trend,'chart'=>$chart,'route_chart'=>$routeChart,'saved'=>$saved,'routes'=>$routes,'rating'=>$average===null||$average===false?null:(float)$average,'sources'=>$sources,'rating_chart'=>$ratingChart];
    }

    public function detail(string $type, int $id, string $period): array
    {
        if (!isset(self::TYPES[$type])) throw new \InvalidArgumentException('Jenis listing tidak valid.');
        if (!isset(self::PERIODS[$period]) && $period!=='semua') $period='7hari';
        $db=Database::connection();
        $filter=isset(self::PERIODS[$period])?" AND viewed_at>=now()-interval '".self::PERIODS[$period]."'":'';
        $q=$db->prepare("SELECT COUNT(*) total,MIN(viewed_at) pertama,MAX(viewed_at) terakhir FROM listing_view WHERE jenis=:type AND target_id=:id{$filter}");
        $q->execute(['type'=>$type,'id'=>$id]);$views=$q->fetch(PDO::FETCH_ASSOC)?:[];
        $total=(int)($views['total']??0);$hasData=$total>0;
        $rangeDays=0.0;
        if($hasData&&$views['pertama']&&$views['terakhir'])$rangeDays=max(1.0,(strtotime((string)$views['terakhir'])-strtotime((string)$views['pertama']))/86400+1);
        $scope=$this->scopeClause($period);
        $params=['type'=>$type,'id'=>$id];
        $interactionCounts=[];
        $q=$db->prepare("SELECT tipe,COUNT(*) jumlah FROM listing_interaksi WHERE jenis=:type AND target_id=:id{$scope} GROUP BY tipe");$q->execute($params);
        foreach($q->fetchAll() as $row)$interactionCounts[$row['tipe']]=(int)$row['jumlah'];
        $favoriteColumn=$type==='wisata'?'id_wisata':'id_umkm';
        $savedQuery="SELECT COUNT(*) FROM favorit WHERE {$favoriteColumn}=:id";
        if($period!=='semua')$savedQuery.=" AND tanggal_simpan>=now()-interval '".self::PERIODS[$period]."'";
        $q=$db->prepare($savedQuery);$q->execute(['id'=>$id]);$saved=(int)$q->fetchColumn();

        $reviewColumn=$favoriteColumn;
        $ratingQuery="SELECT COUNT(*) jumlah,AVG(rating)::numeric(4,2) rata_rata FROM ulasan WHERE {$reviewColumn}=:id AND status='terverifikasi'";
        if($period!=='semua')$ratingQuery.=" AND created_at>=now()-interval '".self::PERIODS[$period]."'";
        $q=$db->prepare($ratingQuery);$q->execute(['id'=>$id]);$rating=$q->fetch(PDO::FETCH_ASSOC)?:['jumlah'=>0,'rata_rata'=>null];
        $distribution=array_fill(1,5,0);
        $distQuery="SELECT rating,COUNT(*) jumlah FROM ulasan WHERE {$reviewColumn}=:id AND status='terverifikasi'";
        if($period!=='semua')$distQuery.=" AND created_at>=now()-interval '".self::PERIODS[$period]."'";
        $q=$db->prepare($distQuery.' GROUP BY rating');$q->execute(['id'=>$id]);foreach($q->fetchAll() as $row)$distribution[(int)$row['rating']]=(int)$row['jumlah'];

        $days=[];$peakDay=null;$peakHours=null;$sources=[];$monthly=[];$newReviews=(int)$rating['jumlah'];
        if($hasData){
            $q=$db->prepare("SELECT (viewed_at AT TIME ZONE 'Asia/Jakarta')::date::text hari,COUNT(*) jumlah FROM listing_view WHERE jenis=:type AND target_id=:id{$filter} GROUP BY 1 ORDER BY 1");$q->execute($params);$days=$q->fetchAll();
            if($days){$peakDay=$days[0];foreach($days as $day)if((int)$day['jumlah']>(int)$peakDay['jumlah'])$peakDay=$day;}
            if($rangeDays>=7){$q=$db->prepare("SELECT floor(extract(hour from viewed_at AT TIME ZONE 'Asia/Jakarta')/2)::int bucket,COUNT(*) jumlah FROM listing_view WHERE jenis=:type AND target_id=:id{$filter} GROUP BY 1 ORDER BY jumlah DESC,bucket LIMIT 1");$q->execute($params);$peakHours=$q->fetch(PDO::FETCH_ASSOC)?:null;if($peakHours){$h=(int)$peakHours['bucket']*2;$peakHours['label']=sprintf('%02d:00–%02d:00 WIB',$h,($h+2)%24);}}
            $q=$db->prepare("SELECT sumber,COUNT(*) jumlah FROM listing_view WHERE jenis=:type AND target_id=:id{$filter} GROUP BY sumber ORDER BY jumlah DESC");$q->execute($params);$sources=$q->fetchAll();
            $q=$db->prepare("SELECT to_char(date_trunc('month',viewed_at AT TIME ZONE 'Asia/Jakarta'),'YYYY-MM') bulan,COUNT(*) jumlah FROM listing_view WHERE jenis=:type AND target_id=:id AND viewed_at>=now()-interval '6 months' GROUP BY 1 ORDER BY 1");$q->execute($params);$monthly=$q->fetchAll();
        }

        $previousTotal=null;
        if(isset(self::PERIODS[$period])){
            $previousInterval=$period==='7hari'?'7 days':($period==='30hari'?'30 days':'6 months');
            $currentInterval=self::PERIODS[$period];
            $q=$db->prepare("SELECT COUNT(*) FROM listing_view WHERE jenis=:type AND target_id=:id AND viewed_at>=now()-interval '{$previousInterval}' AND viewed_at<now()-interval '{$currentInterval}'");$q->execute($params);$previousTotal=(int)$q->fetchColumn();
        }
        $comparison=$previousTotal===null?null:($previousTotal===0?($total>0?'Baru':'Belum ada data periode lalu'):(($total>=$previousTotal?'Naik ':'Turun ').number_format(abs(($total-$previousTotal)/$previousTotal*100),1,',','.').'%'));
        $sixMonthComparison=$this->sixMonthComparison($type,$id);
        $crowd=$db->prepare('SELECT status,created_at FROM crowd_status_log WHERE jenis=:type AND target_id=:id ORDER BY created_at DESC LIMIT 12');$crowd->execute($params);
        $sourceTotal=$total;
        foreach($sources as &$source)$source['persentase']=$sourceTotal>0?round((int)$source['jumlah']/$sourceTotal*100,1):0;unset($source);
        return [
            'period'=>$period,'has_data'=>$hasData,'total'=>$hasData?$total:null,'comparison'=>$comparison,
            'average_day'=>$hasData?round($total/max(1,$rangeDays),1):null,
            'average_month'=>$hasData&&$rangeDays>=30.4375?round($total/($rangeDays/30.4375),1):null,
            'peak_day'=>$peakDay,'peak_hours'=>$peakHours,'range_days'=>$rangeDays,
            'routes'=>(int)($interactionCounts['rute_dibuka']??0),'saved'=>$saved,'shares'=>(int)($interactionCounts['bagikan']??0),
            'sources'=>$sources,'rating_average'=>$rating['rata_rata']===null?null:(float)$rating['rata_rata'],
            'rating_total'=>(int)$rating['jumlah'],'rating_distribution'=>$distribution,'new_reviews'=>$newReviews,
            'months'=>$monthly,'six_month_comparison'=>$sixMonthComparison,'crowd_history'=>$crowd->fetchAll(),
            'daily'=>$days,'period_days'=>$period==='7hari'?7:($period==='30hari'?30:($period==='6bulan'?183:$rangeDays)),
        ];
    }

    private function scopeClause(string $period): string
    {
        return isset(self::PERIODS[$period]) ? " AND created_at>=now()-interval '".self::PERIODS[$period]."'" : '';
    }

    private function sixMonthComparison(string $type,int $id): array
    {
        $q=Database::connection()->prepare("SELECT COUNT(*) FILTER (WHERE viewed_at>=now()-interval '6 months') current_total,COUNT(*) FILTER (WHERE viewed_at>=now()-interval '12 months' AND viewed_at<now()-interval '6 months') previous_total FROM listing_view WHERE jenis=:type AND target_id=:id");
        $q->execute(['type'=>$type,'id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC)?:['current_total'=>0,'previous_total'=>0];
        $current=(int)$row['current_total'];$previous=(int)$row['previous_total'];
        $text=$previous===0?($current>0?'Baru':'Belum ada data periode lalu'):(($current>=$previous?'Naik ':'Turun ').number_format(abs(($current-$previous)/$previous*100),1,',','.').'%');
        return ['current'=>$current,'previous'=>$previous,'text'=>$text];
    }
}
