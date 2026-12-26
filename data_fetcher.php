<?php

require_once __DIR__ . "/src/enums/RegistryType.php";

function getCachedData(string $url, int $cacheDuration = 86400): array
{
    $cacheDir = __DIR__ . "/cache/mcmeta";
    $cacheFile = $cacheDir . "/" . hash("sha256", $url) . ".json";

    // create cache dir
    if (!is_dir($cacheDir)) {
        if (!mkdir($cacheDir, 0755, true) && !is_dir($cacheDir)) {
            throw new RuntimeException("Impossible de créer le dossier de cache.");
        }
    }

    // read cache if valid
    if (is_file($cacheFile) && time() - filemtime($cacheFile) < $cacheDuration) {
        $data = json_decode(file_get_contents($cacheFile), true);

        if (is_array($data)) {
            return $data;
        }
    }

    $response = file_get_contents($url);
    $data = json_decode($response, true);

    if (!is_array($data)) {
        throw new RuntimeException("JSON invalide : " . $url);
    }

    // write cache
    $tempFile = tempnam($cacheDir, "mcmeta_");
    if ($tempFile !== false) {
        if (file_put_contents($tempFile, $response) !== false) {
            rename($tempFile, $cacheFile);
        } else {
            unlink($tempFile);
        }
    }

    return $data;
}

function getData(string $type, bool $tag = false): array
{
    $path = $tag ? "tag/" . $type : $type;
    $url = "https://raw.githubusercontent.com/misode/mcmeta/registries/" . $path . "/data.min.json";
    return getCachedData($url);
}

function getElementsAndTags(string $type): array
{
    $elements = getData($type);
    $tags = getData($type, true);
    $tags = preg_filter("/^/", "#", array_values($tags));
    return array_merge($elements, $tags);
}

function getItems(bool $withTags = false): array
{
    if ($withTags) {
        return getElementsAndTags(RegistryType::ITEM);
    }
    return getData(RegistryType::ITEM);
}

function getEnchantments(): array
{
    return getElementsAndTags(RegistryType::ENCHANTMENT);
}

function getEntityTypes(): array
{
    return getElementsAndTags(RegistryType::ENTITY_TYPE);
}

function getRecipes(): array
{
    return getData(RegistryType::RECIPE);
}

function getBiomes(): array
{
    return getElementsAndTags(RegistryType::BIOME);
}

function getPotions(): array
{
    return getElementsAndTags(RegistryType::POTION);
}

function getStructures(): array
{
    return getElementsAndTags(RegistryType::STRUCTURE);
}

function getVillagerProfessions(): array
{
    return getData(RegistryType::VILLAGER_PROFESSION);
}

function getVillagerTypes(): array
{
    return getData(RegistryType::VILLAGER_TYPE);
}
