# Plan de Acción PLA-114: Misión Instinto 100% Ciego, Imparcial por Sectores, Escenarios Ilustrados, Área Completa y 10 Microjuegos Progresivos

- **Código**: `PLA-114`
- **Fecha**: `2026-11-10`
- **Estado**: Completado y verificado (`508 passed, 7380 assertions`)

## 1. Requerimientos Atendidos
1. **Cero Pistas sobre Rasgos, Macro-Áreas o Psicometría:** Eliminación total de etiquetas (`Macro-Área:`, `Rasgo:`, `"Tu primera reacción revela tu instinto dominante"`, `"El Patrón Oculto"`, `"RADAR 15 MACRO-ÁREAS"`, `"PERFIL STEALTH"`, `"Radar Psicométrico"`).
2. **Orientación Imparcial por Sectores Profesionales:** Sustitución del gráfico/listado sesgado (`ITIC/IGEM/IDCO`) en pantalla final por el análisis neutral de 6 sectores profesionales amplios (`SECTORES_PROFESIONALES`) y barras limpias de fortalezas observadas.
3. **Ilustraciones de Escenarios y Gráficos Limpios:** Creación de 7 fondos vectoriales ilustrativos (`public/images/mision-instinto/bg-*.svg`) asociados a cada problema, recorte suave en sprites RGBA para evitar bordes blancos y cálculo dinámico de ancho en HUD sin traslapes.
4. **Área Completa Sin Textos Adyacentes:** Rediseño de `dashboard/mision-instinto.blade.php` para que `.game-viewport` ocupe el espacio principal completo sin bloques explicativos ni tarjetas inferiores de carreras.
5. **Escenarios No Predictivos y 2 Microjuegos por Nivel con Dificultad Creciente (`getDiffFactor()`):**
   - Banco de 3 escenarios iniciales aleatorios (`APAGON`, `ESTACION`, `FERIA`) + mezcla aleatoria de opciones (`mezclarLista`).
   - 10 microjuegos reales con dificultad creciente entre N1 y N5 y por ronda (`rondaNumero`):
     - `N1_MICRO1`: Memoria de secuencia aleatoria + `N1_MICRO2`: Suma exacta de carga con temporizador.
     - `N2_MICRO1`: Calibración fina ±5% con acople cruzado + `N2_MICRO2`: Circuito lógico 3×3 rotatorio con verificación BFS.
     - `N3_MICRO1`: Intercepción rápida con señales válidas señuelo + `N3_MICRO2`: Sincronización de 4 canales en zona verde.
     - `N4_MICRO1`: Selección estratégica bajo presupuesto máximo y diversidad de ámbitos + `N4_MICRO2`: Memoria de pares contra reloj.
     - `N5_MICRO1`: Estabilización simultánea de 3 barras en caída continua + `N5_MICRO2`: Descifrado de código de 4 símbolos estilo Mastermind (máx. 6 intentos).
