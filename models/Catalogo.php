<?php

/**
 * Consultas de catálogos con sentencias preparadas de PDO.
 */
class Catalogo
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listarTiposPc()
    {
        $sql = "SELECT id_tipo_pc, nom_tipo_pc
                  FROM tipo_pc
                 ORDER BY nom_tipo_pc";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listarAmbientes()
    {
        $sql = "SELECT id_ambiente, nom_ambiente
                  FROM ambiente
                 ORDER BY nom_ambiente";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listarFormaciones()
    {
        $sql = "SELECT f.ficha, f.nom_forma, f.jornada_forma,
                       n.nom_n_forma, a.nom_ambiente
                  FROM formacion f
                  INNER JOIN nivel_formacion n ON n.id_nivel_forma = f.id_nivel_forma
                  INNER JOIN ambiente a ON a.id_ambiente = f.id_ambiente
                 ORDER BY f.ficha";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
