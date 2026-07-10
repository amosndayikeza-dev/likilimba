        </div> <!-- Fin page-content -->
        
        <!-- FOOTER (optionnel) -->
        <footer class="main-footer">
            <p>&copy; <?= date('Y') ?> Likilimba - Gestion d'épargne professionnelle</p>
        </footer>
    </main>
</div> <!-- Fin app-container -->

<!-- ============================================ -->
<!-- POPUP PERSONNALISÉ (Toast circulaire) -->
<!-- ============================================ -->
<div id="customToast" class="toast-overlay">
    <div class="toast-circle">
        <div class="toast-icon" id="toastIcon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="toast-message" id="toastMessage">Succès !</div>
    </div>
</div>

<!-- JS PERSO (AJAX, MODALES, TOAST) -->
<script src="/assets/js/app.js"></script>
</body>
</html>
