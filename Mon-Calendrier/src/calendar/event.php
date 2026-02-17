<?php
namespace calendar; // Changé pour cohérence avec Events.php

class Event { 
    private $id;
    private $name;
    private $description;
    private $start;
    private $end;
    
    public function getid(): int {
        return (int)$this->id; // Corrigé : renvoyait $this->name
    }
    
    public function getname(): string {
        return $this->name;
    }

    public function getdescription(): ?string {
        return $this->description;
    }

    public function getstart(): \DateTime {
        return new \DateTime($this->start);
    }

    public function getend(): \DateTime {
        return new \DateTime($this->end);
    }
}