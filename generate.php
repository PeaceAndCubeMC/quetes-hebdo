<?php

require_once __DIR__ . "/vendor/autoload.php";
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/src/data/QuestParameters.php";
require_once __DIR__ . "/src/enums/AdvancementTrigger.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

authenticate();

const MINECRAFT_PREFIX = "minecraft:";
const ANY = "*";

$rewardFunction = "peaceandcube:quetes/ticket";
$advancementTemplate = array(
    "display" => array(
        "icon" => array(
            "id" => ""
        ),
        "title" => "",
        "description" => ""
    ),
    "parent" => "peaceandcube:quetes/root",
    "criteria" => array(),
    "rewards" => array(
        "function" => $rewardFunction
    )
);

try {
    $params = new QuestParameters($_POST);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    exit($e->getMessage());
}

$questsPath = $_ENV["QUESTS_PATH"];
if (!str_ends_with($questsPath, "/")) {
    $questsPath .= "/";
}

$advancementFileName = $params->year . "-" . str_pad($params->week, 2, "0", STR_PAD_LEFT);

// count existing quests starting with the same name in the folder
$existingQuests = count(glob($questsPath . $advancementFileName . "*"));
$advancementFileName .= "-" . ($existingQuests + 1);

$advancementPath = "peaceandcube:quetes/" . $advancementFileName;

$advancement = $advancementTemplate;

$advancement["display"]["icon"]["id"] = MINECRAFT_PREFIX . $params->icon;
$advancement["display"]["title"] = getAdvancementTitle($params->week, $params->year);
$advancement["display"]["description"] = $params->description;

switch ($params->trigger) {
    case AdvancementTrigger::RECIPE_CRAFTED:
    case AdvancementTrigger::CRAFTER_RECIPE_CRAFTED:
        $value = $params->recipe;
        break;
    case AdvancementTrigger::BREWED_POTION:
        $value = $params->potion;
        break;
    case AdvancementTrigger::PLAYER_KILLED_ENTITY:
    case AdvancementTrigger::BRED_ANIMALS:
    case AdvancementTrigger::SUMMONED_ENTITY:
    case AdvancementTrigger::TAME_ANIMAL:
        $value = $params->entity . ($params->biome !== ANY ? " - " . $params->biome : "");
        break;
    case AdvancementTrigger::ENCHANTED_ITEM:
        $value = $params->item . " - " . $params->enchantment;
        break;
    case AdvancementTrigger::CONSUME_ITEM:
    case AdvancementTrigger::VILLAGER_TRADE:
        $value = $params->item;
        break;
    case AdvancementTrigger::VOLUNTARY_EXILE:
        $value = $params->biome;
        break;
    case AdvancementTrigger::LOCATION:
        $value = $params->structure;
        break;
    case AdvancementTrigger::CURED_ZOMBIE_VILLAGER:
        $value = $params->villagerProfession . " - " . $params->villagerType . " - " . $params->biome;
        break;
}

for ($i = $params->amount; $i > 0; $i--) {
    $criterion = array(
        "trigger" => $params->trigger,
        "conditions" => array()
    );

    switch ($params->trigger) {
        case AdvancementTrigger::RECIPE_CRAFTED:
        case AdvancementTrigger::CRAFTER_RECIPE_CRAFTED:
            $criterion["conditions"]["recipes"] = $params->recipe;
            break;
        case AdvancementTrigger::BREWED_POTION:
            $criterion["conditions"]["potion"]["potions"] = $params->potion;
            break;
        case AdvancementTrigger::PLAYER_KILLED_ENTITY:
        case AdvancementTrigger::SUMMONED_ENTITY:
        case AdvancementTrigger::TAME_ANIMAL:
            $criterion["conditions"]["entity"] = array(
                "type" => "minecraft:entity_properties",
                "entity" => "this",
                "predicate" => array(
                    "entity_type" => withMinecraftPrefix($params->entity)
                )
            );
            if ($params->biome !== ANY) {
                $criterion["conditions"]["entity"]["predicate"]["location"] = array(
                    "biomes" => withMinecraftPrefix($params->biome)
                );
            }
            break;
        case AdvancementTrigger::BRED_ANIMALS:
            $criterion["conditions"]["child"] = array(
                "type" => "minecraft:entity_properties",
                "entity" => "this",
                "predicate" => array(
                    "entity_type" => withMinecraftPrefix($params->entity)
                )
            );
            if ($params->biome !== ANY) {
                $criterion["conditions"]["child"]["predicate"]["location"] = array(
                    "biomes" => withMinecraftPrefix($params->biome)
                );
            }
            break;
        case AdvancementTrigger::ENCHANTED_ITEM:
            if ($params->item !== ANY) {
                $criterion["conditions"]["item"] = array(
                    "items" => withMinecraftPrefix($params->item)
                );
            }
            if ($params->enchantment !== ANY) {
                $criterion["conditions"]["item"]["predicates"] = array(
                    "minecraft:enchantments" => array(
                        array(
                            "enchantments" => withMinecraftPrefix($params->enchantment)
                        )
                    )
                );
            }
            break;
        case AdvancementTrigger::CONSUME_ITEM:
        case AdvancementTrigger::VILLAGER_TRADE:
            if ($params->item !== ANY) {
                $criterion["conditions"]["item"] = array(
                    "items" => withMinecraftPrefix($params->item)
                );
            }
            break;
        case AdvancementTrigger::VOLUNTARY_EXILE:
            if ($params->biome !== ANY) {
                $criterion["conditions"]["player"] = array(
                    "type" => "minecraft:entity_properties",
                    "entity" => "this",
                    "predicate" => array(
                        "location" => array(
                            "biomes" => withMinecraftPrefix($params->biome)
                        )
                    )
                );
            }
            break;
        case AdvancementTrigger::LOCATION:
            $criterion["conditions"]["player"] = array(
                "type" => "minecraft:entity_properties",
                "entity" => "this",
                "predicate" => array(
                    "location" => array(
                        "structures" => withMinecraftPrefix($params->structure)
                    )
                )
            );
            break;
        case AdvancementTrigger::CURED_ZOMBIE_VILLAGER:
            $zombiePredicate = array();
            if ($params->villagerProfession !== ANY) {
                $zombiePredicate["nbt"]["VillagerData"]["profession"] = withMinecraftPrefix($params->villagerProfession);
            }
            if ($params->villagerType !== ANY) {
                $zombiePredicate["nbt"]["VillagerData"]["type"] = withMinecraftPrefix($params->villagerType);
            }
            if ($params->biome !== ANY) {
                $zombiePredicate["location"]["biomes"] = withMinecraftPrefix($params->biome);
            }
            if (!empty($zombiePredicate)) {
                $criterion["conditions"]["zombie"] = array(
                    "type" => "minecraft:entity_properties",
                    "entity" => "this",
                    "predicate" => $zombiePredicate
                );
            }
            break;
    }

    if ($i > 1) {
        if (array_key_exists("player", $criterion["conditions"])) {
            $criterion["conditions"]["player"]["predicate"] += addPlayerAdvancementCheck($advancementPath, $i - 1);
        } else {
            $criterion["conditions"]["player"] = array(
                "type" => "minecraft:entity_properties",
                "entity" => "this",
                "predicate" => addPlayerAdvancementCheck($advancementPath, $i - 1)
            );
        }
    }

    // transform [] into {}
    $criterion["conditions"] = (object) $criterion["conditions"];
    $advancement["criteria"][$i] = $criterion;
}

if (!file_exists("advancements")) {
    mkdir("advancements", 0777, true);
}

// create advancement file
$advancementFile = fopen("advancements/" . $advancementFileName . ".json", "w");
fwrite($advancementFile, json_encode($advancement, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
fclose($advancementFile);

// copy file to quests path
copy("advancements/" . $advancementFileName . ".json", $questsPath . $advancementFileName . ".json");
// save to sqlite
addQuest($advancementFileName, $params->trigger, $value, $params->amount);

function isTag(string $value): bool
{
    return str_starts_with($value, "#");
}

function withMinecraftPrefix(string $value): string
{
    if (isTag($value)) {
        return "#" . MINECRAFT_PREFIX . substr($value, 1);
    }
    return MINECRAFT_PREFIX . $value;
}

function getAdvancementTitle(int $week, int $year): string
{
    $date = new DateTime();
    $date->setISODate($year, $week);
    $startDay = date("d", strtotime($date->format('Y-m-d') . " +6 day"));
    $startMonth = date("m", strtotime($date->format('Y-m-d') . " +6 day"));
    $endDay = date("d", strtotime($date->format('Y-m-d') . " +12 day"));
    $endMonth = date("m", strtotime($date->format('Y-m-d') . " +12 day"));
    return ltrim($startDay, "0") . " " . translateMonthToFrench($startMonth) . " - " . ltrim($endDay, "0") . " " . translateMonthToFrench($endMonth);
}

function translateMonthToFrench(string $month): string
{
    $map = array(
        "01" => "janvier",
        "02" => "février",
        "03" => "mars",
        "04" => "avril",
        "05" => "mai",
        "06" => "juin",
        "07" => "juillet",
        "08" => "août",
        "09" => "septembre",
        "10" => "octobre",
        "11" => "novembre",
        "12" => "décembre"
    );
    return $map[$month];
}

function addPlayerAdvancementCheck(string $advancementPath, int $index): array
{
    return array(
        "type_specific/player" => array(
            "advancements" => array(
                $advancementPath => array(
                    $index => true
                )
            )
        )
    );
}

?>

<!DOCTYPE html>
<html>
    <script>
        function downloadFile() {
            var link = document.createElement("a");
            link.style.display = "none";
            link.download = "<?php echo $advancementFileName; ?>.json";
            link.href = "advancements/<?php echo $advancementFileName; ?>.json";
            document.body.appendChild(link);

            link.click();

            document.body.removeChild(link);
        }
    </script>

    <body>
        <button onclick="downloadFile()">Télécharger le fichier</button>
        <button onclick="window.location.href = 'index.php'">Retour</button>
    </body>
</html>
