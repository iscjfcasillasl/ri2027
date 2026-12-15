<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Database\Seeder;

/**
 * Seeder para poblar la base de datos con los reactivos del
 * Concurso de Ciencias Básicas extraídos del documento oficial.
 */
class ReactivosSeeder extends Seeder
{
    public function run(): void
    {
        $fisica     = Category::where('name', 'Física')->first();
        $quimica    = Category::where('name', 'Química')->first();
        $matematicas = Category::where('name', 'Matemáticas')->first();

        // =====================================================================
        // FÍSICA - 10 reactivos de opción múltiple
        // =====================================================================
        $this->crearReactivo($fisica, 'Determine la velocidad de un objeto cuya trayectoria está determinada por: Y = (2x+3)⁶ / (3x+5)⁴', [
            ['text' => "y' = 12(2x+3)⁵(x+1) / (3x+5)⁵", 'correct' => false],
            ['text' => "y' = 12(2x+3)⁵(x+3) / (3x+5)⁵", 'correct' => false],
            ['text' => "y' = 6(2x+3)⁵(x+2) / (3x+5)⁵", 'correct' => false],
            ['text' => "y' = 12(2x+3)⁵(x+2) / (3x+5)⁵", 'correct' => true],
        ]);

        $this->crearReactivo($fisica, 'Determine la aceleración de un objeto cuya trayectoria está determinada por: Y = (3x-5)⁵ / (5x+3)⁴. Considere Y\' = 12(2x+3)⁵(x+2) / (3x+5)⁵', [
            ['text' => "Y'' = 24(2x+3)⁴(x²+4x+1) / (3x+5)⁵", 'correct' => false],
            ['text' => "Y'' = 12(2x+3)⁴(x²+4x+1) / (3x+5)⁶", 'correct' => false],
            ['text' => "Y'' = 24(2x+3)⁴(x²+4x+1) / (3x+5)⁶", 'correct' => true],
            ['text' => "Y'' = 24(2x+3)³(x²+4x+1) / (3x+5)⁶", 'correct' => false],
        ]);

        $this->crearReactivo($fisica, 'Un ciclista recorre 42 km en 1 hora con 30 minutos. ¿Cuál es su velocidad en m/s?', [
            ['text' => '11.67 m/s', 'correct' => false],
            ['text' => '28 m/s', 'correct' => false],
            ['text' => '7.78 m/s', 'correct' => true],
            ['text' => '42 m/s', 'correct' => false],
        ]);

        $this->crearReactivo($fisica, 'Un objeto en caída libre aumenta su velocidad 20 m/s en 4 segundos y recorre 80 m. ¿Cuál es la aceleración de la gravedad?', [
            ['text' => '10 m/s²', 'correct' => false],
            ['text' => '5 m/s²', 'correct' => true],
            ['text' => '9.8 m/s²', 'correct' => false],
            ['text' => '20 m/s²', 'correct' => false],
        ]);

        $this->crearReactivo($fisica, 'Se deja caer una piedra desde lo alto de un edificio. ¿De qué altura se dejó caer si durante el último segundo de su descenso recorre 10.2 m más que en el segundo anterior? (g = 9.8 m/s²)', [
            ['text' => '15 m', 'correct' => false],
            ['text' => '20 m', 'correct' => true],
            ['text' => '25 m', 'correct' => false],
            ['text' => '30 m', 'correct' => false],
        ]);

        $this->crearReactivo($fisica, '¿Qué tan lejos está la cima de un edificio de la parte superior de una ventana si un objeto tarda 0.2 s en pasar por la ventana que mide 2.2 m de alto?', [
            ['text' => '5 m', 'correct' => true],
            ['text' => '3 m', 'correct' => false],
            ['text' => '7 m', 'correct' => false],
            ['text' => '10 m', 'correct' => false],
        ]);

        $this->crearReactivo($fisica, 'Una pelota se lanza verticalmente hacia arriba. Entre t = 4 s y t = 10 s no hay desplazamiento. ¿Con qué velocidad fue lanzada?', [
            ['text' => '40 m/s', 'correct' => false],
            ['text' => '50 m/s', 'correct' => false],
            ['text' => '70 m/s', 'correct' => true],
            ['text' => '100 m/s', 'correct' => false],
        ]);

        $this->crearReactivo($fisica, 'Un objeto se lanza hacia arriba a 30 m/s desde un edificio de 80 m de altura. ¿Cuánto tarda en llegar al suelo?', [
            ['text' => '6 s', 'correct' => false],
            ['text' => '4 s', 'correct' => false],
            ['text' => '10 s', 'correct' => false],
            ['text' => '8 s', 'correct' => true],
        ]);

        $this->crearReactivo($fisica, 'Un trozo de madera se suelta desde una altura de 1 m sobre un estanque con desaceleración de 4 m/s². ¿Hasta qué profundidad se hunde?', [
            ['text' => '2 m', 'correct' => false],
            ['text' => '2.5 m', 'correct' => true],
            ['text' => '3 m', 'correct' => false],
            ['text' => '1.5 m', 'correct' => false],
        ]);

        $this->crearReactivo($fisica, 'Un objeto se lanza a 20 m/s hacia arriba en un plano inclinado y llega al punto B en 6 s. ¿Cuál es la distancia AB?', [
            ['text' => '120 m', 'correct' => false],
            ['text' => '180 m', 'correct' => false],
            ['text' => '210 m', 'correct' => true],
            ['text' => '240 m', 'correct' => false],
        ]);

        // =====================================================================
        // QUÍMICA - 10 reactivos
        // =====================================================================
        $this->crearReactivo($quimica, 'Balancear por método REDOX: Fe + O₂ → Fe₂O₃', [
            ['text' => '2Fe + 3O₂ → 2Fe₂O₃', 'correct' => false],
            ['text' => '4Fe + 3O₂ → 2Fe₂O₃', 'correct' => true],
            ['text' => 'Fe + O₂ → Fe₂O₃', 'correct' => false],
            ['text' => '3Fe + 2O₂ → Fe₂O₃', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Balancear por método REDOX: Zn + HCl → ZnCl₂ + H₂', [
            ['text' => 'Zn + 2HCl → ZnCl₂ + H₂', 'correct' => true],
            ['text' => '2Zn + 2HCl → 2ZnCl₂ + H₂', 'correct' => false],
            ['text' => 'Zn + HCl → ZnCl₂ + H₂', 'correct' => false],
            ['text' => 'Zn + 4HCl → ZnCl₂ + 2H₂', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Balancear por método REDOX: Cu + HNO₃ → Cu(NO₃)₂ + NO + H₂O', [
            ['text' => 'Cu + 4HNO₃ → Cu(NO₃)₂ + 2NO + 2H₂O', 'correct' => false],
            ['text' => '3Cu + 8HNO₃ → 3Cu(NO₃)₂ + 2NO + 4H₂O', 'correct' => true],
            ['text' => '2Cu + 6HNO₃ → 2Cu(NO₃)₂ + NO + 3H₂O', 'correct' => false],
            ['text' => 'Cu + 2HNO₃ → Cu(NO₃)₂ + NO + H₂O', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Balancear por método REDOX: KMnO₄ + HCl → KCl + MnCl₂ + Cl₂ + H₂O', [
            ['text' => 'KMnO₄ + 8HCl → KCl + MnCl₂ + 3Cl₂ + 4H₂O', 'correct' => false],
            ['text' => '2KMnO₄ + 16HCl → 2KCl + 2MnCl₂ + 5Cl₂ + 8H₂O', 'correct' => true],
            ['text' => '2KMnO₄ + 10HCl → 2KCl + 2MnCl₂ + 3Cl₂ + 5H₂O', 'correct' => false],
            ['text' => 'KMnO₄ + 16HCl → KCl + MnCl₂ + 5Cl₂ + 8H₂O', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Balancear por método REDOX: K₂Cr₂O₇ + FeSO₄ + H₂SO₄ → Fe₂(SO₄)₃ + Cr₂(SO₄)₃ + K₂SO₄ + H₂O', [
            ['text' => 'K₂Cr₂O₇ + 6FeSO₄ + 7H₂SO₄ → 3Fe₂(SO₄)₃ + Cr₂(SO₄)₃ + K₂SO₄ + 7H₂O', 'correct' => true],
            ['text' => '2K₂Cr₂O₇ + 6FeSO₄ + 7H₂SO₄ → 3Fe₂(SO₄)₃ + 2Cr₂(SO₄)₃ + 2K₂SO₄ + 7H₂O', 'correct' => false],
            ['text' => 'K₂Cr₂O₇ + 3FeSO₄ + 4H₂SO₄ → Fe₂(SO₄)₃ + Cr₂(SO₄)₃ + K₂SO₄ + 4H₂O', 'correct' => false],
            ['text' => 'K₂Cr₂O₇ + 6FeSO₄ + 14H₂SO₄ → 3Fe₂(SO₄)₃ + Cr₂(SO₄)₃ + K₂SO₄ + 14H₂O', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Determinar los números cuánticos del Sodio (Na, Z=11). Configuración electrónica: 1s² 2s² 2p⁶ 3s¹', [
            ['text' => 'n=3, l=0, ml=0, ms=+1/2', 'correct' => true],
            ['text' => 'n=2, l=1, ml=0, ms=-1/2', 'correct' => false],
            ['text' => 'n=3, l=1, ml=0, ms=+1/2', 'correct' => false],
            ['text' => 'n=3, l=0, ml=1, ms=+1/2', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Determinar los números cuánticos del Cloro (Cl, Z=17). Configuración electrónica: 1s² 2s² 2p⁶ 3s² 3p⁵', [
            ['text' => 'n=3, l=1, ml=0, ms=+1/2', 'correct' => false],
            ['text' => 'n=3, l=1, ml=-1, ms=-1/2', 'correct' => true],
            ['text' => 'n=3, l=0, ml=0, ms=-1/2', 'correct' => false],
            ['text' => 'n=2, l=1, ml=1, ms=-1/2', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Determinar los números cuánticos del Calcio (Ca, Z=20). Configuración electrónica: 1s² 2s² 2p⁶ 3s² 3p⁶ 4s²', [
            ['text' => 'n=4, l=1, ml=0, ms=-1/2', 'correct' => false],
            ['text' => 'n=3, l=0, ml=0, ms=-1/2', 'correct' => false],
            ['text' => 'n=4, l=0, ml=0, ms=-1/2', 'correct' => true],
            ['text' => 'n=4, l=0, ml=0, ms=+1/2', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Nombrar el siguiente alqueno según nomenclatura IUPAC: CH₂=CH-CH₃', [
            ['text' => 'Propino', 'correct' => false],
            ['text' => 'Propeno', 'correct' => true],
            ['text' => 'Propano', 'correct' => false],
            ['text' => 'Eteno', 'correct' => false],
        ]);

        $this->crearReactivo($quimica, 'Nombrar el siguiente alqueno ramificado según nomenclatura IUPAC: CH₃-CH=C(CH₃)-CH₃', [
            ['text' => '2-metil-2-penteno', 'correct' => false],
            ['text' => '3-metil-2-buteno', 'correct' => false],
            ['text' => '2-metil-2-buteno', 'correct' => true],
            ['text' => '2-metil-1-buteno', 'correct' => false],
        ]);

        // =====================================================================
        // MATEMÁTICAS - 10 reactivos
        // =====================================================================
        $this->crearReactivo($matematicas, 'Determinar el dominio y rango de: Y = x² + 2', [
            ['text' => 'Dom: (-∞, +∞), Rango: [2, +∞)', 'correct' => true],
            ['text' => 'Dom: [0, +∞), Rango: [2, +∞)', 'correct' => false],
            ['text' => 'Dom: (-∞, +∞), Rango: (-∞, +∞)', 'correct' => false],
            ['text' => 'Dom: (-∞, +∞), Rango: (2, +∞)', 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Determinar el dominio y rango de: Y = (x² + 2x + 1) / (x + 1)', [
            ['text' => 'Dom: (-∞, -1) ∪ (-1, +∞), Rango: (-∞, -1) ∪ (-1, +∞)', 'correct' => false],
            ['text' => 'Dom: (-∞, +∞), Rango: (-∞, +∞)', 'correct' => true],
            ['text' => 'Dom: (-∞, -1) ∪ (-1, +∞), Rango: [0, +∞)', 'correct' => false],
            ['text' => 'Dom: (-∞, +∞), Rango: [0, +∞)', 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Realizar la división de monomios: Z = (x³ + 8) / (x + 1)', [
            ['text' => 'x² - x + 1 + 7/(x+1)', 'correct' => true],
            ['text' => 'x² + x - 1 + 7/(x+1)', 'correct' => false],
            ['text' => 'x² - x + 8', 'correct' => false],
            ['text' => 'x² + 2x + 4', 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Realizar la división: Z = (x⁵ + 2x³ + x + 2) / (x - 1)', [
            ['text' => 'x⁴ + x³ + 3x² + 3x + 4 + 6/(x-1)', 'correct' => true],
            ['text' => 'x⁴ + x³ + 2x² + 2x + 3 + 5/(x-1)', 'correct' => false],
            ['text' => 'x⁴ + 2x³ + 3x² + x + 2', 'correct' => false],
            ['text' => 'x⁴ + x³ + 3x² + 3x + 4', 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Determinar la derivada de: Y = (x⁵ + 5x) / (x⁶ + 2)', [
            ['text' => "Y' = (-x¹⁰ - 25x⁶ + 10x⁴ + 10) / (x⁶ + 2)²", 'correct' => true],
            ['text' => "Y' = (5x⁴ + 5)(x⁶ + 2) - 6x⁵(x⁵ + 5x) / (x⁶ + 2)", 'correct' => false],
            ['text' => "Y' = (-x¹⁰ - 25x⁶ + 10) / (x⁶ + 2)²", 'correct' => false],
            ['text' => "Y' = (5x⁴ + 5) / (x⁶ + 2)²", 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Determinar la derivada de: Y = (x³ + 2)(x⁵ - 3)', [
            ['text' => "Y' = 8x⁷ + 10x⁴ - 9x²", 'correct' => true],
            ['text' => "Y' = 3x² · 5x⁴", 'correct' => false],
            ['text' => "Y' = 8x⁷ + 10x⁴", 'correct' => false],
            ['text' => "Y' = 5x⁷ + 10x⁴ - 9x²", 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Resolver la integral: ∫ sen³(x) dx', [
            ['text' => '(3/4)sen(x) - (1/4)sen(3x) + C', 'correct' => true],
            ['text' => '-cos(x) + (1/3)cos³(x) + C', 'correct' => false],
            ['text' => 'sen⁴(x)/4 + C', 'correct' => false],
            ['text' => '-(3/4)cos(x) + (1/4)cos(3x) + C', 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Resolver la integral: ∫ sen³(x)/cos³(x) dx', [
            ['text' => '(tg²(x))/2 + ln|cos(x)| + C', 'correct' => true],
            ['text' => 'tg³(x)/3 + C', 'correct' => false],
            ['text' => '-ln|cos(x)| + tg(x) + C', 'correct' => false],
            ['text' => 'sec²(x)/2 - ln|cos(x)| + C', 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Resolver la integral: ∫ (sen(x) + 1)³/cos³(x) dx', [
            ['text' => '2tg²(x) + 2sec(x)tg(x) + ln|cos(x)| - ln|sec(x) + tg(x)| + C', 'correct' => true],
            ['text' => 'tg³(x) + 3sec(x) + C', 'correct' => false],
            ['text' => 'sec³(x)/3 + tg(x) + C', 'correct' => false],
            ['text' => '2sec²(x) + tg(x) - ln|cos(x)| + C', 'correct' => false],
        ]);

        $this->crearReactivo($matematicas, 'Resolver la integral: ∫ √((x+1)/2) dx', [
            ['text' => '((x+1)^(3/2))/3 + C', 'correct' => true],
            ['text' => '(2/3)(x+1)^(3/2) + C', 'correct' => false],
            ['text' => '√(x+1) + C', 'correct' => false],
            ['text' => '(x+1)^(3/2)/(3√2) + C', 'correct' => false],
        ]);
    }

    /**
     * Método auxiliar para crear un reactivo con sus opciones.
     */
    private function crearReactivo(Category $category, string $questionText, array $options): void
    {
        $question = Question::create([
            'category_id'   => $category->id,
            'question_text' => $questionText,
        ]);

        foreach ($options as $opt) {
            $question->options()->create([
                'option_text' => $opt['text'],
                'is_correct'  => $opt['correct'],
            ]);
        }
    }
}
