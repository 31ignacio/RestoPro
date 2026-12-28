<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProduitController;

// ── AUTH ───────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

// ── MENU PUBLIC (accès client via QR code) ─────────
// ── MENU PUBLIC ─────────────────────────────────────
Route::prefix('menu')->name('menu.')->group(function () {
    Route::get('table/{uuid}',           [App\Http\Controllers\MenuPublicController::class, 'index'])->name('index');
    Route::get('table/{uuid}/suivi',     [App\Http\Controllers\MenuPublicController::class, 'suiviTable'])->name('suivi_table');
    Route::get('table/{uuid}/statut',    [App\Http\Controllers\MenuPublicController::class, 'statutCommandes'])->name('statut');
    Route::post('avis', [App\Http\Controllers\AvisController::class, 'store'])->middleware('throttle:5,10')->name('avis.store');
    Route::post('commander',             [App\Http\Controllers\MenuPublicController::class, 'commander'])->middleware('throttle:10,1')->name('commander');
    Route::put('commande/{numero}/modifier', [App\Http\Controllers\MenuPublicController::class, 'modifierCommande'])->middleware('throttle:20,1')->name('modifier');
    Route::get('commande/{numero}',      [App\Http\Controllers\MenuPublicController::class, 'suivi'])->name('suivi');
});

// ── APP (authentifié) ──────────────────────────────
Route::middleware(['auth', 'actif'])->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ── NOTIFICATIONS ──────────────────────────────
    // (avant tout le reste pour éviter les conflits)
    Route::prefix('notifications')->name('notifs.')->group(function () {
        Route::get('/',            [App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::patch('{n}/lue',    [App\Http\Controllers\NotificationController::class, 'marquerLue'])->name('lue');
        Route::post('toutes-lues', [App\Http\Controllers\NotificationController::class, 'toutesLues'])->name('toutes-lues');
    });

    // ── ADMIN ──────────────────────────────────────
    Route::middleware('permission:admin.users.manage')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users',      App\Http\Controllers\Admin\UserController::class);
        Route::patch('users/{user}/toggle',
            [App\Http\Controllers\Admin\UserController::class, 'toggleActif']
        )->name('users.toggle');
    });
    Route::middleware('permission:admin.settings.manage')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('parametres', App\Http\Controllers\Admin\ParametreController::class);
        Route::get('avis', [App\Http\Controllers\AvisController::class, 'index'])->middleware('role:admin')->name('avis.index');
    });
    Route::middleware('permission:admin.roles.manage')->prefix('admin')->name('admin.')->group(function () {
        Route::get('roles', [App\Http\Controllers\Admin\RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [App\Http\Controllers\Admin\RoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [App\Http\Controllers\Admin\RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [App\Http\Controllers\Admin\RoleController::class, 'destroy'])->name('roles.destroy');
    });

    // ── ADMIN + CAISSIER ───────────────────────────
    Route::middleware('permission:hotel.view')->group(function () {
        Route::get('hebergement/reception', [App\Http\Controllers\ReceptionController::class, 'index'])->name('hotel.reception');
        Route::get('hebergement/archives', [App\Http\Controllers\ReceptionController::class, 'archive'])->name('hotel.archive');
    });
    Route::middleware('permission:hotel.view,rooms.manage')->group(function () {
        Route::get('hebergement/chambres', [App\Http\Controllers\RoomController::class, 'index'])->name('rooms.index');
    });
    Route::middleware('permission:hotel.housekeeping')->group(function () {
        Route::get('hebergement/menage', [App\Http\Controllers\ReceptionController::class, 'housekeeping'])->name('hotel.housekeeping');
    });
    Route::middleware('permission:hotel.manage')->prefix('hebergement')->name('hotel.')->group(function () {
        Route::post('reservations', [App\Http\Controllers\ReceptionController::class, 'storeReservation'])->name('reservations.store');
        Route::patch('reservations/{reservation}/annuler', [App\Http\Controllers\ReceptionController::class, 'cancelReservation'])->name('reservations.cancel');
        Route::post('reservations/{reservation}/check-in', [App\Http\Controllers\ReceptionController::class, 'checkIn'])->name('reservations.checkin');
        Route::post('client-passage/check-in', [App\Http\Controllers\ReceptionController::class, 'walkIn'])->name('walkin');
        Route::post('sejours/{stay}/check-out', [App\Http\Controllers\ReceptionController::class, 'checkOut'])->name('stays.checkout');
        Route::patch('sejours/{stay}/prolonger', [App\Http\Controllers\ReceptionController::class, 'extendStay'])->name('stays.extend');
        Route::get('sejours/{stay}/compte', [App\Http\Controllers\ReceptionController::class, 'account'])->name('stays.account');
        Route::get('sejours/{stay}/ticket', [App\Http\Controllers\ReceptionController::class, 'showStayTicket'])->name('stays.ticket');
        Route::get('factures/{invoice}', [App\Http\Controllers\ReceptionController::class, 'showInvoice'])->name('invoices.show');
        Route::post('sejours/{stay}/paiements', [App\Http\Controllers\ReceptionController::class, 'collectPayment'])->name('stays.payments.store');
    });
    Route::middleware('permission:hotel.housekeeping')->prefix('hebergement')->name('hotel.')->group(function () {
        Route::post('chambres/{room}/nettoyage-valide', [App\Http\Controllers\ReceptionController::class, 'clean'])->name('rooms.clean');
    });

    Route::middleware('permission:rooms.manage')->group(function () {
        Route::post('hebergement/types', [App\Http\Controllers\RoomController::class, 'storeType'])->name('rooms.types.store');
        Route::put('hebergement/types/{roomType}', [App\Http\Controllers\RoomController::class, 'updateType'])->name('rooms.types.update');
        Route::patch('hebergement/types/{roomType}/toggle', [App\Http\Controllers\RoomController::class, 'toggleType'])->name('rooms.types.toggle');
        Route::post('hebergement/chambres', [App\Http\Controllers\RoomController::class, 'store'])->name('rooms.store');
        Route::put('hebergement/chambres/{room}', [App\Http\Controllers\RoomController::class, 'update'])->name('rooms.update');
        Route::patch('hebergement/chambres/{room}/toggle', [App\Http\Controllers\RoomController::class, 'toggle'])->name('rooms.toggle');
    });

    Route::middleware('permission:products.view,products.manage')->group(function () {
        Route::resource('produits', App\Http\Controllers\ProduitController::class)
            ->only(['index', 'show']);
        Route::resource('Recette', App\Http\Controllers\ProduitController::class)
            ->only(['index', 'show'])
            ->parameters(['Recette' => 'produit']);
    });

    Route::middleware('permission:products.manage')->group(function () {
        Route::resource('produits', App\Http\Controllers\ProduitController::class)
            ->only(['store', 'update', 'destroy']);
        Route::patch('produits/{produit}/toggle', [ProduitController::class, 'toggleDisponible'])->name('produits.toggle');
        Route::resource('Recette', App\Http\Controllers\ProduitController::class)
            ->only(['store', 'update', 'destroy'])
            ->parameters(['Recette' => 'produit']);
        Route::patch('Recette/{produit}/toggle', [ProduitController::class, 'toggleDisponible'])->name('Recette.toggle');
    });

    Route::middleware('permission:catalogue.manage')->group(function () {
        // ✅ clients/search AVANT le resource pour éviter le conflit avec {client}
        Route::get('clients/search',
            [App\Http\Controllers\ClientController::class, 'search']
        )->name('clients.search');

        Route::resource('clients',    App\Http\Controllers\ClientController::class);
        Route::resource('depenses',   App\Http\Controllers\DepenseController::class);

        Route::resource('categories', App\Http\Controllers\CategorieController::class);
        Route::patch('categories/{categorie}/toggle', [App\Http\Controllers\CategorieController::class, 'toggleActif'])->name('categories.toggle');
        Route::post('categories/reordonner', [App\Http\Controllers\CategorieController::class, 'reordonner'])->name('categories.reordonner');
        Route::resource('packs', App\Http\Controllers\PackController::class)
            ->only(['index', 'store', 'edit', 'update', 'destroy']);

    });
    Route::middleware('permission:reports.view')->get(
        'rapports', [App\Http\Controllers\RapportController::class, 'index']
    )->name('rapports');

    Route::middleware('permission:magasin.manage')->group(function () {
        Route::get('magasin', [App\Http\Controllers\MagasinController::class, 'index'])->name('magasin.index');
        Route::post('magasin/produits', [App\Http\Controllers\MagasinController::class, 'storeProduct'])->name('magasin.produits.store');
        Route::post('magasin/mouvements', [App\Http\Controllers\MagasinController::class, 'storeMovement'])->name('magasin.mouvements.store');
        Route::get('magasin/etat/pdf', [App\Http\Controllers\MagasinController::class, 'exportEtatPdf'])->name('magasin.etat.pdf');
        Route::get('magasin/export/pdf', [App\Http\Controllers\MagasinController::class, 'exportPdf'])->name('magasin.export.pdf');
    });

    Route::middleware('permission:stocks.manage')->group(function () {
        Route::post('stocks/entree', [App\Http\Controllers\StockController::class, 'entree'])->name('stocks.entree');
        Route::post('stocks/sortie', [App\Http\Controllers\StockController::class, 'sortie'])->name('stocks.sortie');
        Route::get('stocks', [App\Http\Controllers\StockController::class, 'index'])->name('stocks.index');
        Route::get('stocks/etat/pdf', [App\Http\Controllers\StockController::class, 'exportEtatPdf'])->name('stocks.etat.pdf');
        Route::get('stocks/mouvements/pdf', [App\Http\Controllers\StockController::class, 'exportMouvementsPdf'])->name('stocks.mouvements.pdf');
        Route::get('stocks/{stock}', [App\Http\Controllers\StockController::class, 'show'])->name('stocks.show');
        Route::patch('stocks/{stock}/seuil', [App\Http\Controllers\StockController::class, 'ajusterSeuil'])->name('stocks.seuil');
    });

    // ── ADMIN + SERVEUR + CAISSIER ─────────────────
    Route::middleware('permission:orders.view')->group(function () {
        Route::get('commandes/poll', [App\Http\Controllers\CommandeController::class, 'poll'])->name('commandes.poll');
        Route::get('commandes', [App\Http\Controllers\CommandeController::class, 'index'])->name('commandes.index');
        Route::get('commandes/{commande}', [App\Http\Controllers\CommandeController::class, 'show'])->whereNumber('commande')->name('commandes.show');
    });
    Route::middleware('permission:tables.manage')->group(function () {
        Route::patch('tables/{table}/statut', [App\Http\Controllers\TableController::class, 'changerStatut'])->name('tables.statut');
        Route::resource('tables', App\Http\Controllers\TableController::class);
    });

    Route::middleware('permission:orders.manage')->group(function () {

        // ✅ Route spécifique AVANT le resource commandes
        Route::delete(
            'commandes/{commande}/items/{item}',
            [App\Http\Controllers\CommandeController::class, 'removeItem']
        )->name('commandes.items.destroy');

        Route::get('commandes/create', [App\Http\Controllers\CommandeController::class, 'create'])->name('commandes.create');
        Route::post('commandes', [App\Http\Controllers\CommandeController::class, 'store'])->name('commandes.store');
        Route::put('commandes/{commande}', [App\Http\Controllers\CommandeController::class, 'update'])->name('commandes.update');
        Route::patch('commandes/{commande}', [App\Http\Controllers\CommandeController::class, 'update']);
        Route::delete('commandes/{commande}', [App\Http\Controllers\CommandeController::class, 'destroy'])->name('commandes.destroy');
    });

    // ── CAISSE ─────────────────────────────────────
    Route::middleware('permission:cash.manage')->prefix('caisse')->name('caisse.')->group(function () {
        Route::get('/',                          [App\Http\Controllers\CaisseController::class, 'index'])->name('index');
        Route::get('pretes',                     [App\Http\Controllers\CaisseController::class, 'commandesPretes'])->name('pretes');
        Route::get('historique',                 [App\Http\Controllers\CaisseController::class, 'historique'])->name('historique');
        Route::get('produits-vendus/pdf',        [App\Http\Controllers\CaisseController::class, 'exporterProduitsVendusPdf'])->name('produits-vendus.pdf');
        Route::get('produits-vendus',            [App\Http\Controllers\CaisseController::class, 'produitsVendus'])->name('produits-vendus');
        Route::get('historique/{paiement}',      [App\Http\Controllers\CaisseController::class, 'detailPaiement'])->name('paiement.detail');
        Route::post('encaisser/{commande}',      [App\Http\Controllers\CaisseController::class, 'encaisser'])->name('encaisser');
    });

    // ── CUISINE ────────────────────────────────────
    Route::middleware('permission:kitchen.manage')->prefix('cuisine')->name('cuisine.')->group(function () {
        // ✅ Fix : "poll" sans double préfixe "cuisine/cuisine/poll"
        Route::get('poll', [App\Http\Controllers\CuisineController::class, 'poll'])->name('poll');
        Route::get('/',    [App\Http\Controllers\CuisineController::class, 'index'])->name('index');
        Route::patch('{commande}/prendre',
            [App\Http\Controllers\CuisineController::class, 'prendre']
        )->name('prendre');
        Route::patch('{commande}/prete',
            [App\Http\Controllers\CuisineController::class, 'prete']
        )->name('prete');
    });

    // Modifier profil
    Route::get('mon-compte',           [App\Http\Controllers\ProfilController::class, 'index'])->name('profil.index');
    Route::put('mon-compte/password',  [App\Http\Controllers\ProfilController::class, 'updatePassword'])->name('profil.password');
    Route::put('mon-compte/infos',     [App\Http\Controllers\ProfilController::class, 'updateInfos'])->name('profil.infos');

});
