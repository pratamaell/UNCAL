<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/reports', $this->reportData());
    }

    public function export(Request $request): Response
    {
        $data=$this->reportData();
        $stream=fopen('php://temp','r+');
        if($stream===false) throw new \RuntimeException('Tidak dapat menyiapkan file laporan.');
        fwrite($stream,"\xEF\xBB\xBF"); // BOM supaya UTF-8 terbaca baik oleh Excel.
        $write=static function(array $row)use($stream):void{
            $safe=array_map(static function($value){
                if(is_string($value)&&preg_match('/^[\s]*[=+@-]/u',$value)) return "'".$value;
                return $value;
            },$row);
            fputcsv($stream,$safe,',','"','\\');
        };
        $write(['Laporan agregat UNCAL','Dibuat pada',date('Y-m-d H:i:s').' WIB']);
        $write([]);$write(['Ringkasan']);$write(['Metrik','Jumlah','Keterangan']);
        $summary=$data['summary'];
        $write(['Total wisata',(int)$summary['wisata_total'],(int)$summary['wisata_terbit'].' terbit; '.(int)$summary['wisata_pending'].' menunggu']);
        $write(['Total UMKM',(int)$summary['umkm_total'],(int)$summary['umkm_terbit'].' terbit; '.(int)$summary['umkm_pending'].' menunggu']);
        $write(['Pengguna',(int)$summary['pengguna'],'Wisatawan dan pengelola']);
        $write(['Total dilihat',(int)$summary['total_dilihat'],'Kunjungan listing tercatat']);
        $write(['Ulasan terbit',(int)$summary['ulasan_terbit'],'Rating rata-rata: '.($summary['rating_rata_rata']===null?'belum ada':number_format((float)$summary['rating_rata_rata'],1,',','.').' / 5')]);
        $write([]);$write(['Aktivitas dilihat per bulan']);$write(['Bulan','Jumlah dilihat']);
        foreach($data['monthly'] as $row)$write([(string)$row['label'],(int)$row['views']]);
        $write([]);$write(['Ulasan terbit per bulan']);$write(['Bulan','Jumlah ulasan']);
        foreach($data['reviewMonthly'] as $row)$write([(string)$row['label'],(int)$row['jumlah']]);
        $write([]);$write(['Listing terbit per kecamatan']);$write(['Kecamatan','Wisata','UMKM','Total']);
        foreach($data['districts'] as $row)$write([(string)$row['kecamatan'],(int)$row['wisata'],(int)$row['umkm'],(int)$row['jumlah']]);
        $write([]);$write(['Ulasan per jenis']);$write(['Jenis','Jumlah ulasan','Rating rata-rata']);
        foreach(['wisata'=>'Wisata','umkm'=>'UMKM'] as $type=>$label){$row=null;foreach($data['reviews'] as $review)if($review['jenis']===$type){$row=$review;break;}$write([$label,(int)($row['jumlah']??0),!$row||$row['rating']===null?'':(float)$row['rating']]);}
        $write([]);$write(['Listing per kategori']);$write(['Kategori','Jumlah listing']);
        foreach($data['categories'] as $row)$write([(string)$row['nama_kategori'],(int)$row['jumlah']]);
        $write([]);$write(['Listing paling banyak dilihat']);$write(['Nama listing','Jenis','Dilihat','Rute dibuka']);
        foreach($data['top'] as $row)$write([(string)$row['nama'],$row['jenis']==='wisata'?'Wisata':'UMKM',(int)$row['dilihat_count'],(int)$row['rute_dibuka_count']]);
        rewind($stream);$csv=stream_get_contents($stream);fclose($stream);
        return new Response((string)$csv,200,[
            'Content-Type'=>'text/csv; charset=UTF-8',
            'Content-Disposition'=>'attachment; filename="uncal-laporan-agregat-'.date('Y-m-d').'.csv"',
            'Cache-Control'=>'private, no-store',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }

    private function reportData(): array
    {
        $db=Database::connection();
        $summary=$db->query("SELECT
            (SELECT count(*) FROM tempat_wisata WHERE archived_at IS NULL) wisata_total,
            (SELECT count(*) FROM tempat_wisata WHERE status_verifikasi='terverifikasi' AND archived_at IS NULL) wisata_terbit,
            (SELECT count(*) FROM tempat_wisata WHERE status_verifikasi='pending' AND archived_at IS NULL) wisata_pending,
            (SELECT count(*) FROM umkm WHERE archived_at IS NULL) umkm_total,
            (SELECT count(*) FROM umkm WHERE status_verifikasi='terverifikasi' AND archived_at IS NULL) umkm_terbit,
            (SELECT count(*) FROM umkm WHERE status_verifikasi='pending' AND archived_at IS NULL) umkm_pending,
            (SELECT count(*) FROM users WHERE role IN ('wisatawan','pengelola')) pengguna,
            ((SELECT coalesce(sum(dilihat_count),0) FROM tempat_wisata WHERE archived_at IS NULL)+(SELECT coalesce(sum(dilihat_count),0) FROM umkm WHERE archived_at IS NULL)) total_dilihat,
            (SELECT count(*) FROM ulasan r WHERE r.status='terverifikasi' AND ((r.id_wisata IS NOT NULL AND EXISTS(SELECT 1 FROM tempat_wisata w WHERE w.id_wisata=r.id_wisata AND w.status_verifikasi='terverifikasi' AND w.archived_at IS NULL)) OR (r.id_umkm IS NOT NULL AND EXISTS(SELECT 1 FROM umkm m WHERE m.id_umkm=r.id_umkm AND m.status_verifikasi='terverifikasi' AND m.archived_at IS NULL)))) ulasan_terbit,
            (SELECT round(avg(r.rating)::numeric,1) FROM ulasan r WHERE r.status='terverifikasi' AND ((r.id_wisata IS NOT NULL AND EXISTS(SELECT 1 FROM tempat_wisata w WHERE w.id_wisata=r.id_wisata AND w.status_verifikasi='terverifikasi' AND w.archived_at IS NULL)) OR (r.id_umkm IS NOT NULL AND EXISTS(SELECT 1 FROM umkm m WHERE m.id_umkm=r.id_umkm AND m.status_verifikasi='terverifikasi' AND m.archived_at IS NULL)))) rating_rata_rata")->fetch();
        $reviews=$db->query("SELECT jenis,count(*) jumlah,round(avg(rating)::numeric,1) rating FROM (SELECT 'wisata'::text jenis,r.rating FROM ulasan r JOIN tempat_wisata w ON w.id_wisata=r.id_wisata WHERE r.status='terverifikasi' AND w.status_verifikasi='terverifikasi' AND w.archived_at IS NULL UNION ALL SELECT 'umkm',r.rating FROM ulasan r JOIN umkm m ON m.id_umkm=r.id_umkm WHERE r.status='terverifikasi' AND m.status_verifikasi='terverifikasi' AND m.archived_at IS NULL) x GROUP BY jenis ORDER BY jenis")->fetchAll();
        $categories=$db->query("SELECT nama_kategori,count(*) jumlah FROM (SELECT k.nama_kategori FROM tempat_wisata w JOIN kategori k USING(id_kategori) WHERE w.status_verifikasi='terverifikasi' AND w.archived_at IS NULL UNION ALL SELECT k.nama_kategori FROM umkm m JOIN kategori k USING(id_kategori) WHERE m.status_verifikasi='terverifikasi' AND m.archived_at IS NULL) x GROUP BY nama_kategori ORDER BY jumlah DESC,nama_kategori")->fetchAll();
        $top=$db->query("SELECT jenis,nama,dilihat_count,rute_dibuka_count FROM (SELECT 'wisata'::text jenis,w.nama,w.dilihat_count,w.rute_dibuka_count FROM tempat_wisata w WHERE w.status_verifikasi='terverifikasi' AND w.archived_at IS NULL UNION ALL SELECT 'umkm',m.nama_usaha,m.dilihat_count,m.rute_dibuka_count FROM umkm m WHERE m.status_verifikasi='terverifikasi' AND m.archived_at IS NULL) x ORDER BY dilihat_count DESC,nama LIMIT 8")->fetchAll();
        $monthly=$db->query("SELECT to_char(m.bulan,'Mon YYYY') label,COALESCE(v.views,0) views FROM generate_series(date_trunc('month',now() AT TIME ZONE 'Asia/Jakarta')-interval '5 months',date_trunc('month',now() AT TIME ZONE 'Asia/Jakarta'),interval '1 month') AS m(bulan) LEFT JOIN (SELECT date_trunc('month',viewed_at AT TIME ZONE 'Asia/Jakarta') bulan,count(*) views FROM listing_view GROUP BY 1) v USING(bulan) ORDER BY m.bulan")->fetchAll();
        $reviewMonthly=$db->query("SELECT to_char(m.bulan,'Mon YYYY') label,COALESCE(r.jumlah,0) jumlah FROM generate_series(date_trunc('month',now() AT TIME ZONE 'Asia/Jakarta')-interval '5 months',date_trunc('month',now() AT TIME ZONE 'Asia/Jakarta'),interval '1 month') AS m(bulan) LEFT JOIN (SELECT date_trunc('month',r.created_at AT TIME ZONE 'Asia/Jakarta') bulan,count(*) jumlah FROM ulasan r LEFT JOIN tempat_wisata w ON w.id_wisata=r.id_wisata LEFT JOIN umkm u ON u.id_umkm=r.id_umkm WHERE r.status='terverifikasi' AND ((r.id_wisata IS NOT NULL AND w.status_verifikasi='terverifikasi' AND w.archived_at IS NULL) OR (r.id_umkm IS NOT NULL AND u.status_verifikasi='terverifikasi' AND u.archived_at IS NULL)) GROUP BY 1) r USING(bulan) ORDER BY m.bulan")->fetchAll();
        $districts=$db->query("SELECT kecamatan,sum(wisata)::int wisata,sum(umkm)::int umkm,sum(wisata+umkm)::int jumlah FROM (SELECT COALESCE(NULLIF(btrim(kecamatan),''),'Belum diisi') kecamatan,1 wisata,0 umkm FROM tempat_wisata WHERE status_verifikasi='terverifikasi' AND archived_at IS NULL UNION ALL SELECT COALESCE(NULLIF(btrim(kecamatan),''),'Belum diisi'),0,1 FROM umkm WHERE status_verifikasi='terverifikasi' AND archived_at IS NULL) x GROUP BY kecamatan ORDER BY jumlah DESC,kecamatan")->fetchAll();
        $maxViews=max(1,...array_map(static fn(array $row):int=>(int)$row['views'],$monthly));
        $maxReviews=max(1,...array_map(static fn(array $row):int=>(int)$row['jumlah'],$reviewMonthly));
        foreach($summary as $key=>$value)$summary[$key]=$value===null?null:($key==='rating_rata_rata'?(float)$value:(int)$value);
        return compact('summary','reviews','categories','top','monthly','maxViews','reviewMonthly','maxReviews','districts');
    }
}
