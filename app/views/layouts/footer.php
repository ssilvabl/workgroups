    </div>
    
    <footer>
        <p>&copy; 2026 WorkGroups. Todos los derechos reservados.</p>
        <p>Plataforma colaborativa para empresas e instituciones</p>
    </footer>

    <div id="logoutModalBackdrop" class="logout-modal-backdrop" aria-hidden="true">
        <div class="logout-modal" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle">
            <div class="logout-modal__icon">⎋</div>
            <h3 id="logoutModalTitle">Cerrar sesión</h3>
            <p>¿Deseas salir de tu cuenta ahora?</p>
            <div class="logout-modal__actions">
                <button type="button" id="logoutModalCancel" class="btn btn-secondary">Cancelar</button>
                <button type="button" id="logoutModalConfirm" class="btn btn-danger">Sí, salir</button>
            </div>
        </div>
    </div>

    <script>
        (function() {
            function bindLogoutConfirmation() {
                var logoutModal = document.getElementById('logoutModalBackdrop');
                var logoutConfirm = document.getElementById('logoutModalConfirm');
                var logoutCancel = document.getElementById('logoutModalCancel');
                var logoutForm = document.querySelector('form[action*="page=logout"], form[action*="logout"]');

                function closeLogoutModal() {
                    if (!logoutModal) return;
                    logoutModal.classList.remove('is-open');
                    logoutModal.setAttribute('aria-hidden', 'true');
                }

                function openLogoutModal() {
                    if (!logoutModal) return;
                    window.__logoutConfirmed = false;
                    logoutModal.classList.add('is-open');
                    logoutModal.setAttribute('aria-hidden', 'false');
                }

                function triggerLogout() {
                    closeLogoutModal();
                    window.__logoutConfirmed = true;
                    if (logoutForm) {
                        if (typeof logoutForm.requestSubmit === 'function') {
                            logoutForm.requestSubmit();
                        } else {
                            logoutForm.submit();
                        }
                        return;
                    }
                    window.location.href = '<?php echo BASE_URL; ?>?page=logout';
                }

                document.addEventListener('click', function(event) {
                    var target = event.target;
                    var button = target.closest && target.closest('#logoutLink');
                    var link = target.closest && target.closest('a[href*="page=logout"]');
                    var buttonSubmit = target.closest && target.closest('button[data-logout-confirm="true"]');
                    if ((button || link || buttonSubmit) && (target.closest && target.closest('form'))) {
                        logoutForm = target.closest('form');
                    }
                    if (button || link || buttonSubmit) {
                        event.preventDefault();
                        if (target.closest && target.closest('form')) {
                            logoutForm = target.closest('form');
                        }
                        openLogoutModal();
                    }
                }, true);

                if (logoutForm) {
                    logoutForm.addEventListener('submit', function(event) {
                        if (!window.__logoutConfirmed) {
                            event.preventDefault();
                            openLogoutModal();
                        }
                    }, true);
                }

                if (logoutCancel) {
                    logoutCancel.addEventListener('click', function() {
                        window.__logoutConfirmed = false;
                        closeLogoutModal();
                    });
                }

                if (logoutConfirm) {
                    logoutConfirm.addEventListener('click', function() {
                        triggerLogout();
                    });
                }

                if (logoutModal) {
                    logoutModal.addEventListener('click', function(event) {
                        if (event.target === logoutModal) {
                            window.__logoutConfirmed = false;
                            closeLogoutModal();
                        }
                    });
                }

                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        window.__logoutConfirmed = false;
                        closeLogoutModal();
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindLogoutConfirmation);
            } else {
                bindLogoutConfirmation();
            }
        })();
    </script>
</body>
</html>
