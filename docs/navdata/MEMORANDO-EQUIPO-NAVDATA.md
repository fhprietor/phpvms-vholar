# Memorando: corrección de espacios aéreos de Colombia en NavData

**Para:** equipo de NavData
**De:** operaciones / desarrollo de Vholar
**Fecha:** 25 de noviembre de 2026
**Asunto:** datos incorrectos de áreas de Colombia que están produciendo falsos
positivos y sanciones injustas

## Resumen

Al revisar dos PIREPs sancionados por invasión de espacio aéreo encontramos que
el problema **no estaba en los pilotos sino en los datos de NavData** que usan
tanto el servidor como el cliente. La validación contra el AIP Colombia (ENR 5.1)
da **21 discrepancias en 38 áreas**: 4 límites verticales incorrectos, 15 áreas
que faltan, 1 de más y una geometría claramente desplazada. Dos vuelos han
quedado marcados por datos erróneos.

## Hallazgos

### 1. SKP32 / GUABITO: geometría desplazada 6,53 NM (crítico)

| | Centro | Radio |
|---|---|---|
| **AIP ENR 5.1** | **032730N / 0763000W** | **3 NM** |
| **NavData** | 032407N / 0762420W | 3 NM |

El centro de NavData coincide a **0,12 NM** con la referencia **«CLO 210
N03°24'07"W076°24'20"»** de la misma tabla del AIP: parece que se digitalizó la
referencia en vez del centro del área.

**Impacto:** el VHR7262 (SKBQ–SKCL) fue marcado como «PROHIBITED SKP32». Con el
círculo oficial la traza pasa a **3,12 NM fuera** del área. **Falso positivo.**

### 2. Límites verticales incorrectos (4)

| Área | AIP | NavData | Efecto |
|---|---|---|---|
| **SKR11** | 9.000 ft AMSL – FL190 | GND – FL999 | **VHR863 a FL376 estaba por encima del techo**: se sancionó sin invasión. |
| **SKR9** | GND – 11.500 ft | GND – 8.500 ft | 3.000 ft menos que el AIP. |
| **SKP35** | GND – 12.000 ft | GND – 11.000 ft | 1.000 ft menos. |
| **SKD36** | GND – 10.000 ft AGL | GND – 1.000 ft | Área prácticamente eliminada. |

`SKR10` (GND/UNL vs GND/FL999) y las variantes SKR5 NORTE/CORREDOR no son
errores: FL999 equivale a UNL y los límites de esas variantes coinciden con la
carta.

### 3. Áreas que faltan (15)

SKD41, SKD43, SKD46, SKP48, SKR1, SKR6, SKR7, SKR8, SKR23, SKR24, SKR44, SKR45,
SKR47, SKR49, SKR50.

### 4. Área de más (1)

SKD38 / ENERGÍA (GND/2500) no está en la tabla ENR 5.1 vigente.

### 5. Geometría sin verificar (5)

SKP30, SKP31, SKR19, SKR25 y SKR39 son circulares o polígonos definidos en las
cartas ENR 5.1-x. No hemos podido validarlos con una fuente accesible: **pedimos
que se comparen con la carta**. SKP28 sí está verificado: NavData lo tiene a
0,07 NM del VOR TQS con 10 NM de radio, correcto.

## Lo que pedimos

1. **Corregir** SKP32 (centro 032730N/0763000W, radio 3 NM) y los cuatro límites
   verticales de la tabla.
2. **Añadir** las 15 áreas que faltan y **revisar** SKD38.
3. **Verificar la geometría** de SKP30, SKP31, SKR19, SKR25 y SKR39 contra las
   cartas ENR 5.1-x.
4. **Indicarnos la procedencia y la fecha de importación** del dataset de
   Colombia (parece OpenAIP) y si el error se puede repetir en otros países.
5. **Avisar cuando esté corregido**, para retirar las correcciones temporales
   que hemos puesto en Vholar y volver a usar NavData como única fuente.

## Cómo verificarlo

```bash
php artisan phpvms:airspace-validate
php artisan phpvms:airspace-validate --json
```

El comando compara la caché de áreas con la tabla ENR 5.1. El detalle completo,
con las fuentes, está en `docs/navdata/VALIDACION-ESPACIOS-CO.md`.

## Por qué corre prisa

Dos pilotos han recibido marcas por invasión de espacio aéreo con datos
incorrectos y uno fue sancionado. Mientras los datos no se corrijan, el servidor
y el cliente seguirán avisando en falso y el staff tomará decisiones sobre
información errónea.

Quedamos a la espera de vuestra confirmación para retirar los parches.
