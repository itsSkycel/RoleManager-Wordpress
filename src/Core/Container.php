<?php

namespace RoleManager\Core;

/**
 * Service Container (inspiré de Laravel)
 * Pattern IoC (Inversion of Control)
 */
class Container
{
    /**
     * Services enregistrés
     */
    private array $bindings = [];

    /**
     * Instances singleton
     */
    private array $instances = [];

    /**
     * Enregistre un service
     */
    public function bind(string $abstract, callable $concrete): void
    {
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'shared' => false
        ];
    }

    /**
     * Enregistre un service en singleton
     */
    public function singleton(string $abstract, callable $concrete): void
    {
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'shared' => true
        ];
    }

    /**
     * Résout et retourne une instance
     */
    public function make(string $abstract): mixed
    {
        // Si c'est un singleton déjà instancié
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // Si le service est enregistré
        if (isset($this->bindings[$abstract])) {
            $concrete = $this->bindings[$abstract]['concrete'];
            $instance = $concrete($this);

            // Si c'est un singleton, le mettre en cache
            if ($this->bindings[$abstract]['shared']) {
                $this->instances[$abstract] = $instance;
            }

            return $instance;
        }

        // Sinon, essayer de l'instancier directement
        return new $abstract();
    }

    /**
     * Vérifie si un service est enregistré
     */
    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }

    /**
     * Enregistre une instance existante
     */
    public function instance(string $abstract, object $instance): void
    {
        $this->instances[$abstract] = $instance;
    }
}
