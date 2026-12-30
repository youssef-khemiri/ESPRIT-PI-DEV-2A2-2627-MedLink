<?php
namespace Controllers\FrontOffice;

use Controllers\Controller;
use Models\Journal;
use Models\Recipe;

// Ajout / retrait d'un repas dans le journal du visiteur (formulaires POST, puis retour à l'accueil).
class JournalController extends Controller {
    public function __construct(private Journal $journal, private Recipe $recipes) {}

    public function add(): void {
        $id = (int)($_POST['id_recette'] ?? 0);
        if ($id > 0 && $this->recipes->exists($id)) {
            $this->journal->add($id);
        }
        $this->redirect('/');
    }

    public function remove(): void {
        $id = (int)($_POST['id_recette'] ?? 0);
        if ($id > 0) {
            $this->journal->remove($id);
        }
        $this->redirect('/');
    }
}
