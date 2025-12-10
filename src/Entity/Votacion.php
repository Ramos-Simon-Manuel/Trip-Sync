<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'votaciones')]
class Votacion
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'Ramsey\Uuid\Doctrine\UuidGenerator')]
    #[ORM\Column(type: 'guid', unique: true)]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: Viaje::class)]
    #[ORM\JoinColumn(name: 'viaje_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Viaje $viaje = null;

    #[ORM\ManyToOne(targetEntity: Propuesta::class)]
    #[ORM\JoinColumn(name: 'propuesta_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Propuesta $propuesta = null;

    #[ORM\ManyToOne(targetEntity: Usuario::class)]
    #[ORM\JoinColumn(name: 'creado_por', referencedColumnName: 'id', nullable: true)]
    private ?Usuario $creadoPor = null;

    #[ORM\Column(type: 'string', length: 32, options: ['default' => 'abierta'])]
    private string $estado = 'abierta';

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $iniciadaEn;

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $terminaEn;

    public function __construct()
    {
        $this->iniciadaEn = new \DateTimeImmutable();
        $this->terminaEn = $this->iniciadaEn->modify('+3 days');
    }

    public function getId(): ?string { return $this->id; }

    public function getViaje(): ?Viaje { return $this->viaje; }
    public function setViaje(Viaje $v): self { $this->viaje = $v; return $this; }

    public function getPropuesta(): ?Propuesta { return $this->propuesta; }
    public function setPropuesta(Propuesta $p): self { $this->propuesta = $p; return $this; }

    public function getCreadoPor(): ?Usuario { return $this->creadoPor; }
    public function setCreadoPor(?Usuario $u): self { $this->creadoPor = $u; return $this; }

    public function getEstado(): string { return $this->estado; }
    public function setEstado(string $e): self { $this->estado = $e; return $this; }

    public function getIniciadaEn(): \DateTimeImmutable { return $this->iniciadaEn; }
    public function setIniciadaEn(\DateTimeImmutable $d): self { $this->iniciadaEn = $d; return $this; }

    public function getTerminaEn(): \DateTimeImmutable { return $this->terminaEn; }
    public function setTerminaEn(\DateTimeImmutable $d): self { $this->terminaEn = $d; return $this; }
}
