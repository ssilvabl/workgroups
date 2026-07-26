    </div>
    
    <footer>
        <p>&copy; 2026 WorkGroups. Todos los derechos reservados.</p>
        <p>Plataforma colaborativa para empresas e instituciones</p>
    </footer>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var logoutLink = document.getElementById('logoutLink');
            if (logoutLink) {
                logoutLink.addEventListener('click', function(event) {
                    if (!confirm('¿Estás seguro de que deseas cerrar sesión?')) {
                        event.preventDefault();
                    }
                });
            }
        });
    </script>
</body>
</html>
