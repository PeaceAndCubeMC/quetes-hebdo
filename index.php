<?php

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/data_fetcher.php";
require_once __DIR__ . "/db.php";

authenticate();
$_SESSION["delete_quest_token"] ??= bin2hex(random_bytes(32));

?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/ico" href="./favicon.ico" />
    <link rel="stylesheet" href="styles.css" />
    <link href="https://cdn.datatables.net/v/dt/jq-3.7.0/dt-1.13.6/datatables.min.css" rel="stylesheet">
    <script src="https://cdn.datatables.net/v/dt/jq-3.7.0/dt-1.13.6/datatables.min.js"></script>
    <script src="js/conditions.js"></script>
    <script src="js/api_functions.js"></script>
    <title>Quêtes hebdo - PeaceAndCube</title>
</head>
<body>
    <!-- QUESTS -->
    <div class="header">
        <h1 id="quests">Quêtes hebdo</h1>
        <button onclick="window.location.href = '#bingo'">Configurer le serveur Bingo</button>
    </div>

    <h2>Créer une quête</h2>
    <form action="generate.php" method="post">

        <fieldset class="section">
            <legend>Affichage</legend>
            <div>
                <label for="week">Semaine</label>
                <input type="number" id="week" name="week" min="1" max="52" value="<?php echo date("W"); ?>" required>
            </div>
            <div>
                <label for="year">Année</label>
                <input type="number" id="year" name="year" min="<?php echo date("Y"); ?>" max="2100" value="<?php echo date("Y"); ?>" required>
            </div>
            <div>
                <label for="icon">Icône</label>
                <select id="icon" name="icon">
                    <?php
                        $items = getItems();
                        foreach ($items as $item) {
                            echo "<option value='" . $item . "'>" . $item . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-icon" placeholder="Filtre" onkeyup="filterElements('filter-icon', 'icon')">
            </div>
            <div>
                <label for="description">Description</label>
                <input type="text" id="description" name="description" placeholder="Description" required>
            </div>
        </fieldset>

        <fieldset class="section">
            <legend>Conditions</legend>
            <div>
                <label for="trigger">Type de condition</label>
                <select id="trigger" name="trigger">
                    <option value="minecraft:recipe_crafted">Craft d'une recette</option>
                    <option value="minecraft:crafter_recipe_crafted">Craft d'une recette dans un fabricateur</option>
                    <option value="minecraft:brewed_potion">Craft d'une potion</option>
                    <option value="minecraft:player_killed_entity">Entité tuée</option>
                    <option value="minecraft:summoned_entity">Entité invoquée</option>
                    <option value="minecraft:bred_animals">Reproduction d'animaux</option>
                    <option value="minecraft:tame_animal">Animal apprivoisé</option>
                    <option value="minecraft:enchanted_item">Item enchanté</option>
                    <option value="minecraft:consume_item">Item consommé</option>
                    <option value="minecraft:villager_trade">Trade avec un villageois</option>
                    <option value="minecraft:voluntary_exile">Déclenchement d'un raid</option>
                    <option value="minecraft:location">Découverte d'une structure</option>
                    <option value="minecraft:cured_zombie_villager">Zombie-villageois soigné</option>
                </select>
            </div>

            <div class="target" id="target-recipe">
                <label for="recipe">Recette</label>
                <select id="recipe" name="recipe" onchange="updateIconSelect('recipe')">
                    <?php
                        $recipes = getRecipes();
                        foreach ($recipes as $recipe) {
                            $recipe = htmlspecialchars($recipe, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $recipe . "'>" . $recipe . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-recipe" placeholder="Filtre" onkeyup="filterElements('filter-recipe', 'recipe')">
                <button id="random" type="button" onclick="chooseRandomly('recipe')">Choisir aléatoirement</button>
            </div>

            <div class="target" id="target-potion">
                <label for="potion">Potion</label>
                <select id="potion" name="potion">
                    <?php
                        $potions = getPotions();
                        foreach ($potions as $potion) {
                            $potion = htmlspecialchars($potion, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $potion . "'>" . $potion . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-potion" placeholder="Filtre" onkeyup="filterElements('filter-potion', 'potion')">
                <button id="random" type="button" onclick="chooseRandomly('potion')">Choisir aléatoirement</button>
            </div>

            <div class="target" id="target-entity">
                <label for="entity">Entité</label>
                <select id="entity" name="entity">
                    <?php
                        $entityTypes = getEntityTypes();
                        foreach ($entityTypes as $entityType) {
                            $entityType = htmlspecialchars($entityType, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $entityType . "'>" . $entityType . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-entity" placeholder="Filtre" onkeyup="filterElements('filter-entity', 'entity')">
                <button id="random" type="button" onclick="chooseRandomly('entity')">Choisir aléatoirement</button>
            </div>

            <div class="target" id="target-item">
                <label for="item">Item</label>
                <select id="item" name="item" onchange="updateIconSelect('item')">
                    <?php
                        echo "<option value='*'>*</option>";

                        $items = getItems(true);
                        foreach ($items as $item) {
                            $item = htmlspecialchars($item, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $item . "'>" . $item . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-item" placeholder="Filtre" onkeyup="filterElements('filter-item', 'item')">
                <button id="random" type="button" onclick="chooseRandomly('item')">Choisir aléatoirement</button>
            </div>

            <div class="target" id="target-enchantment">
                <label for="enchantment">Enchantement</label>
                <select id="enchantment" name="enchantment">
                    <?php
                        echo "<option value='*'>*</option>";

                        $enchantments = getEnchantments();
                        foreach ($enchantments as $enchantment) {
                            $enchantment = htmlspecialchars($enchantment, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $enchantment . "'>" . $enchantment . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-enchantment" placeholder="Filtre" onkeyup="filterElements('filter-enchantment', 'enchantment')">
                <button id="random" type="button" onclick="chooseRandomly('enchantment')">Choisir aléatoirement</button>
            </div>

            <div class="target" id="target-villager-profession">
                <label for="villager-profession">Profession de villageois</label>
                <select id="villager-profession" name="villager-profession">
                    <?php
                        echo "<option value='*'>*</option>";

                        $professions = getVillagerProfessions();
                        foreach ($professions as $profession) {
                            $profession = htmlspecialchars($profession, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $profession . "'>" . $profession . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-villager-profession" placeholder="Filtre" onkeyup="filterElements('filter-villager-profession', 'villager-profession')">
                <button id="random" type="button" onclick="chooseRandomly('villager-profession')">Choisir aléatoirement</button>
            </div>

            <div class="target" id="target-villager-type">
                <label for="villager-type">Type de villageois</label>
                <select id="villager-type" name="villager-type">
                    <?php
                        echo "<option value='*'>*</option>";

                        $types = getVillagerTypes();
                        foreach ($types as $type) {
                            $type = htmlspecialchars($type, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $type . "'>" . $type . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-villager-type" placeholder="Filtre" onkeyup="filterElements('filter-villager-type', 'villager-type')">
                <button id="random" type="button" onclick="chooseRandomly('villager-type')">Choisir aléatoirement</button>
            </div>

            <div class="target" id="target-biome">
                <label for="biome">Biome</label>
                <select id="biome" name="biome">
                    <?php
                        echo "<option value='*'>*</option>";

                        $biomes = getBiomes();
                        foreach ($biomes as $biome) {
                            $biome = htmlspecialchars($biome, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $biome . "'>" . $biome . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-biome" placeholder="Filtre" onkeyup="filterElements('filter-biome', 'biome')">
                <button id="random" type="button" onclick="chooseRandomly('biome')">Choisir aléatoirement</button>
            </div>

            <div class="target" id="target-structure">
                <label for="structure">Structure</label>
                <select id="structure" name="structure">
                    <?php
                        $structures = getStructures();
                        foreach ($structures as $structure) {
                            $structure = htmlspecialchars($structure, ENT_QUOTES, "UTF-8");
                            echo "<option value='" . $structure . "'>" . $structure . "</option>";
                        }
                    ?>
                </select>
                <input type="text" id="filter-structure" placeholder="Filtre" onkeyup="filterElements('filter-structure', 'structure')">
                <button id="random" type="button" onclick="chooseRandomly('structure')">Choisir aléatoirement</button>
            </div>

            <div id="note"></div>
            <div>
                <label for="amount">Nombre de fois</label>
                <input type="number" id="amount" name="amount" min="1" value="1" required>
            </div>
        </fieldset>

        <input type="submit" value="Créer la quête">

        <button type="button" onclick="synchronizeQuests()">Lancer le script de synchronisation des quêtes</button>
    </form>

    <h2>Liste des quêtes précédentes</h2>
    <form id="deleteQuest" method="post" action="delete_quest.php">
        <input type="hidden" name="token" value="<?= $_SESSION["delete_quest_token"] ?>">
        <input type="hidden" name="id">
    </form>
    <table id="previousQuests">
        <thead>
            <th>Nom</th>
            <th>Type de condition</th>
            <th>Valeur</th>
            <th>Nombre de fois</th>
            <th>Action</th>
        </thead>
        <tbody>
            <?php getQuests() ?>
        </tbody>
    </table>

    <!-- BINGO -->
    <h1 id="bingo">Serveur Bingo</h1>

    <button type="button" onclick="startBingoServer()">Réinitialiser la carte et lancer le serveur</button>
    <button type="button" onclick="stopBingoServer()">Arrêter le serveur</button>
</body>
</html>
