<?php
// /includes/footer.php
?>
    </div> <!-- Fin del .container-fluid p-4 -->
</div> <!-- Fin de #content -->
</div> <!-- Fin de .wrapper -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Lógica del Menú Lateral -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var btn = document.getElementById('sidebarCollapse');
        if (btn) {
            btn.addEventListener('click', function() {
                var sb = document.getElementById('sidebar');
                if (sb) sb.classList.toggle('active');
            });
        }
    });
</script>

<!-- Botpress Webchat Flotante (Lily - Asistente POS Getsemaní) -->
<script src="https://cdn.botpress.cloud/webchat/v3.7/inject.js"></script>
<script src="https://files.bpcontent.cloud/2026/08/12/01/20260812011240-H8H750U4.js" defer></script>

</body>
</html>
