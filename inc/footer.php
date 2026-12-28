    </main>
  </div>
</div>
<script>
  (function () {
    var body = document.body;
    function toggle() { body.classList.toggle('menu-open'); }
    var b = document.getElementById('menuBtn'), s = document.getElementById('scrim');
    if (b) b.addEventListener('click', toggle);
    if (s) s.addEventListener('click', toggle);
  })();
</script>
</body>
</html>
