</div>
</main>
<script>
// Butang papar/sembunyi kata laluan: letak data-toggle-pass pada butang dan data-target pada id input
document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById(btn.dataset.target);
        var tunjuk = input.type === 'password';
        input.type = tunjuk ? 'text' : 'password';
        btn.querySelector('span').textContent = tunjuk ? 'visibility_off' : 'visibility';
    });
});
</script>
</body></html>
