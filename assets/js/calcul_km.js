/**
 * Script JavaScript pour le calcul automatique des indemnités kilométriques
 */

class CalculKmHelper {
    constructor() {
        this.tauxKm = 0.35; // Taux par défaut, peut être modifié
        this.init();
    }

    init() {
        // Attendre que le DOM soit chargé
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setupEventListeners());
        } else {
            this.setupEventListeners();
        }
    }

    setupEventListeners() {
        // Détecter les champs de kilométrage
        document.querySelectorAll('[data-calcul-km]').forEach(field => {
            field.addEventListener('input', (e) => this.calculerKm(e.target));
        });

        // Bouton de calcul automatique depuis adresses
        document.querySelectorAll('[data-calcul-adresses]').forEach(button => {
            button.addEventListener('click', (e) => this.calculerDepuisAdresses(e));
        });

        // Bouton de calcul manuel
        document.querySelectorAll('[data-calcul-manuel]').forEach(button => {
            button.addEventListener('click', (e) => this.calculerManuel(e));
        });
    }

    /**
     * Calculer l'indemnité kilométrique à partir d'un champ de distance
     */
    calculerKm(input) {
        const km = parseFloat(input.value);
        if (isNaN(km) || km <= 0) {
            return;
        }

        const montant = km * this.tauxKm;
        const montantField = input.closest('.row')?.querySelector('[data-montant-km]');
        
        if (montantField) {
            montantField.value = montant.toFixed(2);
            this.triggerChange(montantField);
        }

        // Mettre à jour l'affichage si présent
        const display = input.closest('.row')?.querySelector('[data-display-km]');
        if (display) {
            display.textContent = `${montant.toFixed(2)} €`;
        }
    }

    /**
     * Calculer depuis deux adresses
     */
    async calculerDepuisAdresses(event) {
        event.preventDefault();
        const button = event.target.closest('button');
        const container = button.closest('[data-calcul-adresses-container]');
        
        const adresseDepart = container?.querySelector('[data-adresse-depart]')?.value;
        const adresseArrivee = container?.querySelector('[data-adresse-arrivee]')?.value;
        const kmField = container?.querySelector('[data-km-result]');
        const montantField = container?.querySelector('[data-montant-result]');

        if (!adresseDepart || !adresseArrivee) {
            this.showAlert('Veuillez remplir les deux adresses', 'warning');
            return;
        }

        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Calcul...';

        try {
            const response = await fetch('../includes/calcul_km_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'calculer_adresses',
                    adresse_depart: adresseDepart,
                    adresse_arrivee: adresseArrivee,
                    taux_km: this.tauxKm
                })
            });

            const data = await response.json();

            if (data.success) {
                if (kmField) kmField.value = data.distance;
                if (montantField) montantField.value = data.montant.toFixed(2);
                
                this.showAlert(`Distance calculée : ${data.distance} km - Indemnité : ${data.montant.toFixed(2)} €`, 'success');
                
                // Déclencher le calcul si le champ km existe
                if (kmField) {
                    kmField.dispatchEvent(new Event('input'));
                }
            } else {
                this.showAlert(data.message || 'Erreur lors du calcul', 'danger');
            }
        } catch (error) {
            console.error('Erreur:', error);
            this.showAlert('Erreur de connexion. Vérifiez votre connexion Internet.', 'danger');
        } finally {
            button.disabled = false;
            button.innerHTML = '<i class="bi bi-geo-alt"></i> Calculer la distance';
        }
    }

    /**
     * Calculer depuis une distance manuelle
     */
    calculerManuel(event) {
        event.preventDefault();
        const button = event.target.closest('button');
        const container = button.closest('[data-calcul-manuel-container]');
        
        const distanceInput = container?.querySelector('[data-distance-manuelle]');
        const montantField = container?.querySelector('[data-montant-result]');

        if (!distanceInput || !distanceInput.value) {
            this.showAlert('Veuillez saisir une distance', 'warning');
            return;
        }

        const distance = parseFloat(distanceInput.value);
        if (isNaN(distance) || distance <= 0) {
            this.showAlert('La distance doit être un nombre positif', 'warning');
            return;
        }

        const montant = distance * this.tauxKm;
        
        if (montantField) {
            montantField.value = montant.toFixed(2);
            this.triggerChange(montantField);
        }

        this.showAlert(`Indemnité calculée : ${montant.toFixed(2)} €`, 'success');
    }

    /**
     * Déclencher un événement change sur un champ
     */
    triggerChange(field) {
        field.dispatchEvent(new Event('change', { bubbles: true }));
        field.dispatchEvent(new Event('input', { bubbles: true }));
    }

    /**
     * Afficher une alerte
     */
    showAlert(message, type = 'info') {
        // Créer ou récupérer le conteneur d'alertes
        let alertContainer = document.getElementById('calcul-km-alerts');
        if (!alertContainer) {
            alertContainer = document.createElement('div');
            alertContainer.id = 'calcul-km-alerts';
            alertContainer.className = 'position-fixed top-0 end-0 p-3';
            alertContainer.style.zIndex = '9999';
            document.body.appendChild(alertContainer);
        }

        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        alertContainer.appendChild(alert);

        // Supprimer après 5 secondes
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }

    /**
     * Définir le taux kilométrique
     */
    setTauxKm(taux) {
        this.tauxKm = parseFloat(taux) || 0.35;
    }
}

// Initialiser le helper
const calculKmHelper = new CalculKmHelper();

// Exposer globalement si nécessaire
window.CalculKmHelper = CalculKmHelper;
window.calculKmHelper = calculKmHelper;

