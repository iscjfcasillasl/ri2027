"""
Pruebas unitarias para Analítica Psicométrica, Ponderación por Latencia y Arquetipos Conductuales (PLA-119).
Ejecutar con: python -m unittest python/test_analitica.py
"""

import os
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from analitica_psicometrica import AnalizadorPsicometrico


class TestAnaliticaPsicometricaPla119(unittest.TestCase):
    def setUp(self) -> None:
        self.analizador = AnalizadorPsicometrico()

    def test_factor_latencia_decision(self) -> None:
        self.assertEqual(self.analizador.factor_latencia_decision(2200), 1.5)
        self.assertEqual(self.analizador.factor_latencia_decision(6500), 1.0)
        self.assertEqual(self.analizador.factor_latencia_decision(12500), 0.5)

    def test_inferir_perfil_vocacional_arquetipos_y_zscore(self) -> None:
        res = self.analizador.inferir_perfil_vocacional_arquetipos(
            scores_macro_areas={"TECH": 85.0, "ING": 80.0, "CIENCIA": 72.0, "SOCIAL": 35.0},
            latencias_ms=[2800, 3100, 3500],
            rondas_completadas=4,
            eventos_resiliencia=1,
            cohorte_subsistema=[55.0, 62.0, 68.0, 74.0],
        )
        self.assertEqual(res["nivel_confianza"], "ALTO")
        self.assertEqual(len(res["arquetipos_top3"]), 3)
        self.assertGreater(res["multiplicador_latencia_promedio"], 1.0)
        self.assertIn("z_score_subsistema", res)
        self.assertNotEqual(res["z_score_subsistema"], 0.0)

    def test_decisiones_lentas_reducen_peso_multilateral(self) -> None:
        out = self.analizador.inferir_perfil_vocacional_arquetipos(
            scores_macro_areas={"AGRO": 88.0, "BIO": 76.0, "TECH": 64.0},
            latencias_ms=[11000, 12500],
            rondas_completadas=3,
            eventos_resiliencia=2,
            cohorte_subsistema=[60.0, 70.0, 80.0],
        )
        self.assertEqual(out["nivel_confianza"], "MEDIO")
        self.assertLess(out["multiplicador_latencia_promedio"], 1.0)


if __name__ == "__main__":
    unittest.main()
