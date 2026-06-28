    </main>

    <footer class="footer">
        <p>© <?= date('Y') ?> <?= $tenant['name'] ?> | کارمن، همراه هوشمند خودروی شما</p>
        <p style="font-size: 0.8rem; margin-top: 0.5rem; opacity: 0.6;">
            فونت: Peyda | منبع: bama.ir
        </p>
    </footer>

    <script src="assets/js/app.js"></script>
    <script src="assets/js/global-particles.js"></script>
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js')
                .then(reg => console.log('SW registered'))
                .catch(err => console.log('SW error:', err));
        }
    </script>
</body>
</html>