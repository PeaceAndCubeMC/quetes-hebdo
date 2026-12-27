<?php

class QuestParameters
{
    public int $week;
    public int $year;
    public string $icon;
    public string $description;
    public string $trigger;
    public string $recipe;
    public string $potion;
    public string $entity;
    public string $item;
    public string $enchantment;
    public string $biome;
    public string $structure;
    public string $villagerProfession;
    public string $villagerType;
    public int $amount;

    public function __construct(array $data)
    {
        $this->week = filter_var($data["week"] ?? null, FILTER_VALIDATE_INT);
        $this->year = filter_var($data["year"] ?? null, FILTER_VALIDATE_INT);
        $this->icon = $data["icon"];
        $this->description = $data["description"];
        $this->trigger = $data["trigger"];
        $this->recipe = $data["recipe"];
        $this->potion = $data["potion"];
        $this->entity = $data["entity"];
        $this->item = $data["item"];
        $this->enchantment = $data["enchantment"];
        $this->biome = $data["biome"];
        $this->structure = $data["structure"];
        $this->villagerProfession = $data["villager-profession"];
        $this->villagerType = $data["villager-type"];
        $this->amount = filter_var($data["amount"] ?? null, FILTER_VALIDATE_INT);

        $this->validate();
    }

    private function validate(): void
    {
        if ($this->week === false || $this->week < 1 || $this->week > 53) {
            throw new InvalidArgumentException("Invalid week");
        }

        if ($this->year === false || $this->year < (int) date("Y")) {
            throw new InvalidArgumentException("Invalid year");
        }

        if ($this->amount === false || $this->amount < 1) {
            throw new InvalidArgumentException("Invalid amount");
        }
    }
}
