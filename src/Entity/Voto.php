<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'votos')]
class Voto
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'Ramsey\Uuid\Doctrine\UuidGenerator')]
    #[ORM\Column(type: 'guid', unique: true)]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Votacion::class)]
    #[ORM\JoinColumn(name: 'votacion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Votacion $votacion = null;

    #[ORM\ManyToOne(targetEntity: Usuario::class)]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: false)]
    private ?Usuario $usuario = null;

    #[ORM\Column(type: 'string', length: 16)]
    private string $opcion;

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $creadoEn;

    public function __construct()
    {
        $this->creadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?string { return $this->id; }

    public function getVotacion(): ?Votacion { return $this->votacion; }
    public function setVotacion(Votacion $v): self { $this->votacion = $v; return $this; }

    public function getUsuario(): ?Usuario { return $this->usuario; }
    public function setUsuario(Usuario $u): self { $this->usuario = $u; return $this; }

    public function getOpcion(): string { return $this->opcion; }
    public function setOpcion(string $o): self { $this->opcion = $o; return $this; }

    public function getCreadoEn(): \DateTimeImmutable { return $this->creadoEn; }
}

