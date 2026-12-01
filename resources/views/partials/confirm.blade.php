{{--
    Confirmações do checkout: sempre SweetAlert2, nunca o confirm() nativo do navegador.
    Usa o Swal do sistema se existir; senão carrega uma versão fixa do CDN.
    Uso (Alpine): cppConfirm({ title, text, confirmText }).then(ok => ok && $wire.metodo())
--}}
@once
<script>
    window.cppConfirm = window.cppConfirm || (() => {
        const src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js';
        let loading = null;
        const load = () => window.Swal
            ? Promise.resolve(window.Swal)
            : (loading ??= new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = src;
                script.onload = () => resolve(window.Swal);
                script.onerror = reject;
                document.head.appendChild(script);
            }));
        const accent = () => {
            const root = document.querySelector('.cpp') || document.documentElement;
            const rgb = getComputedStyle(root).getPropertyValue('--cpp-500').trim()
                || getComputedStyle(document.documentElement).getPropertyValue('--primary-500').trim();
            return rgb ? `rgb(${rgb})` : undefined;
        };
        load().catch(() => null);

        return (options = {}) => load()
            .then(Swal => Swal.fire({
                icon: options.icon || 'warning',
                title: options.title || 'Tem certeza?',
                text: options.text || '',
                showCancelButton: true,
                confirmButtonText: options.confirmText || 'Confirmar',
                cancelButtonText: options.cancelText || 'Cancelar',
                confirmButtonColor: accent(),
                reverseButtons: true,
                focusCancel: true,
            }))
            .then(result => Boolean(result.isConfirmed));
    })();
</script>
@endonce
