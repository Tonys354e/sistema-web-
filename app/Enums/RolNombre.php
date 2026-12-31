<?php

namespace App\Enums;

/**
 * Los 4 roles fijos de cuenta (SPEC §5.1). El valor coincide con rol.nombre.
 */
enum RolNombre: string
{
    case MesaDePartes = 'Mesa de Partes';
    case SecretariaGeneral = 'Secretaría General';
    case Trabajador = 'Trabajador';
    case AdministradorTI = 'Administrador TI';

    public function descripcion(): string
    {
        return match ($this) {
            self::MesaDePartes => 'Revisa y registra los documentos que ingresan',
            self::SecretariaGeneral => 'Registra el proveído, deriva los documentos y gestiona los proyectos',
            self::Trabajador => 'Consulta y atiende los documentos asignados',
            self::AdministradorTI => 'Gestiona usuarios, roles, áreas, trabajadores y proyectos',
        };
    }
}
