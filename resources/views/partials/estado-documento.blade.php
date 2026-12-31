{{-- Estado del documento (SPEC §9). Azul registrado, ámbar en proceso, verde atendido; nunca rojo de alarma (RN-08). --}}
@php $valor = $estado instanceof \App\Enums\EstadoDocumento ? $estado->value : $estado; @endphp
<span @class(['etiqueta', 'etiqueta-registrado' => $valor === 'Registrado', 'etiqueta-proceso' => $valor === 'Derivado', 'etiqueta-atendido' => $valor === 'Atendido'])>{{ $texto ?? $valor }}</span>
