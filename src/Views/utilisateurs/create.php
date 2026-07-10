<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-user-plus" style="color: var(--gold);"></i> Ajouter un utilisateur</h2>
        <a href="/utilisateurs" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>
    
    <form action="/api/utilisateurs" method="POST" class="ajax-form">
        <div class="row">
            <div class="col">
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="prenom" class="form-control" required>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Téléphone *</label>
                    <input type="tel" name="telephone" class="form-control" required>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label>Mot de passe *</label>
            <input type="password" name="mot_de_passe" class="form-control" required minlength="6">
            <small style="color: var(--gray-600);">Minimum 6 caractères.</small>
        </div>
        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
            <a href="/utilisateurs" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>
