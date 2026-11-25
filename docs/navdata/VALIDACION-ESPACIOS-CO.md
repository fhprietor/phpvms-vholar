# Validación de espacios aéreos de Colombia contra el AIP

Fecha: 2026-11-25. Alcance: las 26 áreas `SK*` que hay en la caché de NavData
(`storage/app/auditoria/airspaces.json`) frente a la tabla **ENR 5.1** del AIP
Colombia (zomas prohibidas, restringidas y peligrosas).

## Fuente y método

- **Límites verticales**: tabla ENR 5.1 del eAIP de Colombia
  ([eAIP, AIRAC AMDT 73/26](https://eaip-colombia.atnaerocivil.gov.co/eaip/)),
  sección «Zonas prohibidas, restringidas y peligrosas». Es la fuente de la
  constante `AirspaceValidate::AIP`.
- **Geometría**: definiciones de las cartas ENR 5.1-x y del FLIP. Solo se ha
  podido verificar un subconjunto (ver abajo); el resto queda marcado para
  revisión con la carta.
- **Comando reproducible**:

```bash
php artisan phpvms:airspace-validate
php artisan phpvms:airspace-validate --json
```

## Límites verticales: discrepancias

+-------+-------------------------------+---------------------------+-------------------+
| Área  | AIP ENR 5.1                   | NavData                   | Estado            |
+-------+-------------------------------+---------------------------+-------------------+
| SKD36 | GND / 10000 FT AGL            | GND / 1000ft MSL          | DIFERENTE         |
| SKD37 | GND / 4500 FT AGL             | GND / 4500ft MSL          | OK                |
| SKD41 | GND / 20000 FT AGL            | —                         | FALTA EN NAVDATA  |
| SKD43 | GND / 6500 FT AGL             | —                         | FALTA EN NAVDATA  |
| SKD46 | GND / 8000 FT AGL             | —                         | FALTA EN NAVDATA  |
| SKP28 | GND / 9000 FT AGL             | GND / 9000ft MSL          | OK                |
| SKP29 | GND / 10500 FT AMSL           | GND / 10500ft MSL         | OK                |
| SKP30 | GND / 8500 FT AMSL            | GND / 8500ft MSL          | OK                |
| SKP31 | GND / 14000 FT AMSL           | GND / 14000ft MSL         | OK                |
| SKP32 | GND / 8000 FT AMSL            | GND / 8000ft MSL          | OK                |
| SKP35 | GND / 12000 FT AMSL           | GND / 11000ft MSL         | DIFERENTE         |
| SKP48 | GND / 12500 FT AMSL           | —                         | FALTA EN NAVDATA  |
| SKR1  | 500 FT AMSL / 3500 FT AMSL    | —                         | FALTA EN NAVDATA  |
| SKR5  | GND / 8000 FT AMSL            | GND / 6500ft MSL          | DIFERENTE         |
| SKR5  | GND / 8000 FT AMSL            | GND / 5000ft MSL          | DIFERENTE         |
| SKR5  | GND / 8000 FT AMSL            | GND / 8000ft MSL          | OK                |
| SKR6  | GND / 17500 FT AGL            | —                         | FALTA EN NAVDATA  |
| SKR7  | 9000 FT AMSL / FL190          | —                         | FALTA EN NAVDATA  |
| SKR8  | GND / 7000 FT AMSL            | —                         | FALTA EN NAVDATA  |
| SKR9  | GND / 11500 FT AMSL           | GND / 8500ft MSL          | DIFERENTE         |
| SKR10 | GND / UNL                     | GND / FL999               | OK                |
| SKR11 | 9000 FT AMSL / FL190          | GND / FL999               | DIFERENTE         |
| SKR12 | 10500 FT AMSL / 17500 FT AMSL | 10500ft MSL / 17500ft MSL | OK                |
| SKR16 | GND / 4500 FT AMSL            | GND / 4500ft MSL          | OK                |
| SKR17 | GND / 2000 FT AMSL            | GND / 2000ft MSL          | OK                |
| SKR18 | GND / 5500 FT AMSL            | GND / 5500ft MSL          | OK                |
| SKR19 | GND / 7500 FT AMSL            | GND / 7500ft MSL          | OK                |
| SKR23 | 5000 FT AMSL / 18000 FT AMSL  | —                         | FALTA EN NAVDATA  |
| SKR24 | 10000 FT AMSL / 18000 FT AMSL | —                         | FALTA EN NAVDATA  |
| SKR25 | GND / 5000 FT AMSL            | GND / 5000ft MSL          | OK                |
| SKR26 | GND / 12500 FT AMSL           | GND / 12500ft MSL         | OK                |
| SKR27 | GND / 9000 FT AMSL            | GND / 9000ft MSL          | OK                |
| SKR33 | GND / 13000 FT AMSL           | GND / 13000ft MSL         | OK                |
| SKR39 | GND / 2500 FT AMSL            | GND / 2500ft MSL          | OK                |
| SKR40 | GND / 18500 FT AMSL           | GND / 18500ft MSL         | OK                |
| SKR44 | GND / 8500 FT AMSL            | —                         | FALTA EN NAVDATA  |
| SKR45 | GND / 1000 FT AMSL            | —                         | FALTA EN NAVDATA  |
| SKR47 | GND / 6500 FT AMSL            | —                         | FALTA EN NAVDATA  |
| SKR49 | GND / 2000 FT AMSL            | —                         | FALTA EN NAVDATA  |
| SKR50 | GND / 18000 FT AGL            | —                         | FALTA EN NAVDATA  |
| SKD38 | —                             | GND / 2500ft MSL          | EXTRA (no en AIP) |
+-------+-------------------------------+---------------------------+-------------------+
21 discrepancias de 38 áreas del AIP

### Las cuatro que importan (límites incorrectos)

| Área | AIP | NavData | Efecto |
|---|---|---|---|
| **SKR11** | 9.000 ft AMSL – FL190 | GND – FL999 | **VHR863 a FL376 estaba por encima del techo → no invadió**. Se sancionó con datos malos. |
| **SKR9** | GND – 11.500 ft | GND – 8.500 ft | El área es 3.000 ft más alta en el AIP. |
| **SKP35** | GND – 12.000 ft | GND – 11.000 ft | 1.000 ft menos que el AIP. |
| **SKD36** | GND – 10.000 ft AGL | GND – 1.000 ft | Área prácticamente eliminada por el dato. |

`SKR10` (GND/UNL frente a GND/FL999) y las variantes `SKR5` NORTE/CORREDOR/SUR
**no son discrepancias reales**: FL999 equivale a UNL y la tabla resumen del AIP
solo publica SKR5 SUR, mientras que NORTE (6.500) y CORREDOR (5.000) salen en la
carta.

### Áreas que faltan en NavData (15)

SKD41, SKD43, SKD46, SKP48, SKR1, SKR6, SKR7, SKR8, SKR23, SKR24, SKR44, SKR45,
SKR47, SKR49, SKR50.

### Área de más

SKD38 / ENERGÍA (GND/2500) no aparece en la tabla ENR 5.1 vigente.

## Geometría

| Área | AIP | NavData | Estado |
|---|---|---|---|
| **SKP32** | círculo 3 NM en **032730N/0763000W** | centro 032407N/0762420W, radio 3 NM | **MAL: 6,53 NM desplazado** |
| **SKP28** | círculo 10 NM sobre TQS VOR-DME (N0°44'31,70" W75°14'00,26") | centro 0,7433/−75,2336, radio ~10 NM | **BIEN: 0,07 NM** |
| SKP30, SKP31, SKR19, SKR25, SKR39 | círculos o polígonos según carta | sin verificar con carta | **PENDIENTE DE REVISIÓN** |

El caso de SKP32 es un error de digitalización: su centro en NavData coincide a
0,12 NM con la referencia **«CLO 210 N03°24'07"W076°24'20"»** de la misma tabla
del AIP, no con el centro del área.

## Impacto en casos reales

- **VHR7262** (SKBQ–SKCL, 25-nov): marcado como «PROHIBITED SKP32». Con el
  círculo oficial la traza pasa a **6,12 NM del centro → 3,12 NM fuera del
  área**. **Falso positivo.** El informe automático ya se regeneró como «no
  reproducida».
- **VHR863** (SKBO–KATL, 16-nov): marcado como «RESTRICTED SKR11» y sancionado.
  A FL376 estaba **por encima de FL190**, el techo real del área. **La sanción
  no se sostiene** por el dato vertical, con independencia de la geometría.

---

## Resolución (2026-11-25)

El equipo de **NavData** corrigió el índice el mismo día: SKP32 (círculo oficial),
SKR11, SKR9, SKP35 y SKD36, añadió las 15 áreas que faltaban (con geometría de
ENR 6.2), dio de baja SKD38 y verificó SKP30 (estaba 0,92 NM al suroeste de TOL),
SKP31, SKR19, SKR25 y SKR39. SKP28 ya era correcto.

**Verificación nuestra:**

1. Caché refrescada desde la API (768 celdas, 2.662 áreas).
2. `php artisan phpvms:airspace-validate` → **0 discrepancias de 40 entradas**
   del AIP (incluidas las variantes SKR5 NORTE/CORREDOR, ya mapeadas).
3. `config/airspace_overrides.php` **vaciado**: vuelve a mandar NavData como
   única fuente. El mecanismo queda disponible para otros países.
4. Informe del VHR7262 regenerado sin parches → **no reproducida** (0 muestras).

### Reauditoría de los 10 PIREPs marcados por el cliente

| Vuelo | Resultado con datos corregidos |
|---|---|
| **863** SKBO–KATL | **Sin intrusión** (SKR11 a FL376 > FL190; lo más cerca, SKP35 a 0,6 NM) |
| **7281** SKSM–SKBO | **Sin intrusión** (SKR11 a 0,3 NM del borde) |
| **630** KEWR–SKBO | **Sin intrusión** (SKR11 a 1,7 NM) |
| **8055** SKBQ–SKCL | **Sin intrusión** (SKP32 era falso positivo; SKR24 a 1,2 NM) |
| **904** LPPT–OTHH | **Dentro de OER41** (8 muestras, Restricted) |
| **904** SKRG–LPPT | **Dentro de LP-R42B SINTRA** (5 muestras, Restricted) |
| **35CH** UAAA–VIAR | **Dentro de OPP249A** (13) y **OPP215** (5), Prohibited |
| **76** LIRF–SKBO | Danger SVD2522/Solenzara (advertencia) + Restricted LP-TRA54, LER71; Prohibited Torrejón (1) |
| **10CH** EYKA–LPPR | Danger LF-D18A5/Groix + Restricted LP-R24C, LF-R13C |
| **679** LIRF–SKCG | Danger Solenzara + Restricted Salamanca; Prohibited Torrejón (1) |

**Consecuencia:** los cuatro casos colombianos (SKR11/SKP32) eran **falsos
positivos por datos** y las sanciones deben revisarse. Los vuelos
internacionales sí tienen incursiones reales en áreas Restricted/Prohibited; en
varios, lo que marcó el cliente era un área **Danger** (advertencia, no
incumplimiento), pero la auditoría encuentra además áreas Restricted/Prohibited.

**Pendiente en el cliente:** vmsOpenAcars usa una copia local de NavData
(`source=local`); hasta que la refresque seguirá avisando de SKR11/SKP32 en
falso. La corrección del servicio ya está hecha.
