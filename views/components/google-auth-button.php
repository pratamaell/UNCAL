<?php
$googleFlow=$googleFlow??'register';
$googleHref='/auth/google?flow='.rawurlencode($googleFlow);
if($googleFlow==='register')$googleHref.='&role=wisatawan';
?>
<div class="auth-divider"><span>atau</span></div>
<a class="google-auth-button" href="<?= $e($googleHref) ?>" <?= $googleFlow==='register'?'data-google-auth-register':'' ?>>
    <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/><path fill="#4285F4" d="M47.98 24.55c0-1.57-.15-3.09-.39-4.55H24v9.02h13.48c-.6 2.96-2.27 5.47-4.73 7.16l7.63 5.91c4.45-4.11 7.6-10.16 7.6-17.54Z"/><path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a23.9 23.9 0 0 0 0 21.56l7.98-6.19Z"/><path fill="#34A853" d="M24 48c6.47 0 11.9-2.13 15.87-5.91l-7.63-5.91c-2.12 1.43-4.83 2.27-8.24 2.27-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/></svg>
    <span>Lanjutkan dengan Google</span>
</a>
