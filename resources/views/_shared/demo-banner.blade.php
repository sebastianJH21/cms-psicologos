@if (config('app.demo') && !config('app.demo_ocultar_franja'))
    <div role="status" style="position:fixed;top:0;left:0;right:0;z-index:9999;background:#b45309;color:#fff;text-align:center;font-size:1.3rem;line-height:1.4;padding:.6rem 1.2rem;font-family:system-ui,-apple-system,sans-serif;">
        Sitio de demostración — contenido ficticio con fines de presentación
    </div>
@endif
