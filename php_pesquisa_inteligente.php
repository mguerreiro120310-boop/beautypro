<?php
// BeautyPro - Motor de Pesquisa Inteligente (sinônimos, tolerância a erros, preço e duração)
declare(strict_types=1);
if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }

function search_norm(string $s): string
{
    $map = [
        'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o',
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c',
        'Á'=>'a','À'=>'a','Ã'=>'a','Â'=>'a','É'=>'e','È'=>'e','Ê'=>'e',
        'Í'=>'i','Ì'=>'i','Î'=>'i','Ó'=>'o','Ò'=>'o','Õ'=>'o','Ô'=>'o',
        'Ú'=>'u','Ù'=>'u','Û'=>'u','Ç'=>'c',
    ];
    $s = mb_strtolower(strtr($s, $map), 'UTF-8');
    $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

function beauty_synonyms(): array
{
    return [
        ['unha', 'unhas', 'mao', 'maos', 'pe', 'pes', 'manicure', 'pedicure', 'esmalte', 'esmaltacao', 'cuticula', 'cutilagem', 'gel', 'nail'],
        ['corte', 'cortar', 'franja', 'pontas', 'bordado', 'visagismo', 'tesoura'],
        ['escova', 'secar', 'chapinha', 'prancha', 'babyliss', 'modelar', 'modelada', 'modeladora', 'liso', 'penteado', 'finalizacao', 'styling'],
        ['coloracao', 'tinta', 'pintar', 'cor', 'loiro', 'loira', 'mecha', 'mechas', 'luzes', 'iluminada', 'iluminadas', 'raiz', 'brancos', 'colorimetria'],
        ['hidratacao', 'hidratar', 'tratamento', 'tratamentos', 'nutricao', 'nutritivo', 'reconstrucao', 'cronograma', 'ressecado', 'maciez', 'brilho', 'capilar'],
        ['maquiagem', 'make', 'makeup', 'festa', 'noiva', 'noivas', 'madrinha', 'madrinhas', 'formatura', 'formanda', 'pele', 'blindada', 'glow', 'producao'],
        ['cabelo', 'cabelos', 'fio', 'fios', 'hair'],
    ];
}

/** Verifica se $needle casa como palavra ou prefixo de palavra (>=4 letras) dentro de $haystack */
function has_word_match(string $haystack, string $needle): bool
{
    if ($needle === '' || $haystack === '') return false;
    foreach (explode(' ', $haystack) as $w) {
        if ($w === $needle) return true;
        if (strlen($needle) >= 4 && str_starts_with($w, $needle)) return true;
    }
    return false;
}

/**
 * Pesquisa inteligente de serviços e profissionais.
 * Se $salonId === null, pesquisa em todos os salões ativos.
 */
function smart_search(string $rawQuery, ?int $salonId = null, int $limit = 12): array
{
    $norm = search_norm($rawQuery);

    // Detecta intenção de preço ("ate 100", "barato") e duração ("rapido", "45 min")
    $maxPrice = null;
    if (preg_match('/(?:ate|menos de|maximo|r\$)\s*(\d{2,4})/', mb_strtolower($rawQuery, 'UTF-8'), $m)) {
        $maxPrice = (float)$m[1];
    } elseif (str_contains($norm, 'barato') || str_contains($norm, 'economico')) {
        $maxPrice = 95.0;
    }

    $maxDuration = null;
    if (preg_match('/(\d{2,3})\s*min/', $norm, $m)) {
        $maxDuration = (int)$m[1];
    } elseif (str_contains($norm, 'rapido') || str_contains($norm, 'express')) {
        $maxDuration = 50;
    }

    // Remove palavras vazias ("quero", "fazer", "ate", "reais"...)
    $stop = ['de','da','do','das','dos','para','com','sem','quero','fazer','procuro','busco','um','uma','no','na','em','ate','reais','min','minutos','barato','economico','rapido','express'];
    $tokens = array_values(array_filter(
        explode(' ', $norm),
        fn($w) => strlen($w) >= 2 && !in_array($w, $stop, true) && !ctype_digit($w)
    ));

    // Expande sinônimos para cada termo pesquisado
    $groups = beauty_synonyms();
    $expanded = [];
    foreach ($tokens as $tk) {
        $syns = [$tk];
        foreach ($groups as $g) {
            foreach ($g as $word) {
                if ($word === $tk || (strlen($tk) >= 4 && (str_starts_with($word, $tk) || levenshtein($tk, $word) <= 1))) {
                    $syns = array_merge($syns, $g);
                    break;
                }
            }
        }
        $expanded[$tk] = array_values(array_unique($syns));
    }

    $where  = 'sv.active=1 AND s.active=1';
    $params = [];
    if ($salonId !== null) {
        $where .= ' AND sv.salon_id=?';
        $params[] = $salonId;
    }

    $rows = all(
        "SELECT sv.*, s.name salon_name, s.slug salon_slug, s.address salon_address, s.primary_color,
                GROUP_CONCAT(DISTINCT CASE WHEN p.active=1 THEN p.name END ORDER BY p.name SEPARATOR ', ') pro_names,
                GROUP_CONCAT(DISTINCT CASE WHEN p.active=1 THEN COALESCE(NULLIF(p.work_location,''), s.address) END SEPARATOR ' | ') locations
         FROM services sv
         JOIN salons s ON s.id = sv.salon_id
         LEFT JOIN professional_services ps ON ps.service_id = sv.id
         LEFT JOIN professionals p ON p.id = ps.professional_id
         WHERE $where
         GROUP BY sv.id
         ORDER BY sv.price ASC",
        $params
    );

    $results = [];
    foreach ($rows as $r) {
        if ($maxPrice !== null && (float)$r['price'] > $maxPrice) continue;
        if ($maxDuration !== null && (int)$r['duration_min'] > $maxDuration) continue;

        $score = 0;
        if (!$tokens) {
            // Busca apenas por filtro ("até 100", "rápido") ou vazia (sugestões populares)
            $score = 10;
        } else {
            $fName = search_norm((string)$r['name']);
            $fCat  = search_norm((string)$r['category']);
            $fDesc = search_norm((string)$r['description']);
            $fPros = search_norm((string)($r['pro_names'] . ' ' . $r['salon_name'] . ' ' . $r['locations']));
            $allWords = array_unique(explode(' ', "$fName $fCat $fDesc $fPros"));

            foreach ($expanded as $orig => $syns) {
                $tokenScore = 0;
                // Match direto por palavra/prefixo no nome ou categoria vale mais
                if (has_word_match($fName, $orig)) $tokenScore = max($tokenScore, 45);
                if (has_word_match($fCat, $orig))  $tokenScore = max($tokenScore, 35);
                if (has_word_match("$fDesc $fPros", $orig)) $tokenScore = max($tokenScore, 22);

                // Match por sinônimos (respeitando fronteira de palavra para evitar "cor" em "corte" ou "pe" em "pele")
                if ($tokenScore < 30) {
                    foreach ($syns as $syn) {
                        if (has_word_match($fName, $syn)) { $tokenScore = max($tokenScore, 28); break; }
                        if (has_word_match($fCat, $syn))  { $tokenScore = max($tokenScore, 24); }
                        if (has_word_match("$fDesc $fPros", $syn)) { $tokenScore = max($tokenScore, 14); }
                    }
                }

                // Tolerância a erro de digitação (fuzzy Levenshtein <= 2)
                if ($tokenScore === 0 && strlen($orig) >= 4) {
                    foreach ($allWords as $w) {
                        if (strlen($w) >= 4 && (str_starts_with($w, $orig) || levenshtein($orig, $w) <= 2)) {
                            $tokenScore = 14;
                            break;
                        }
                    }
                }

                if ($tokenScore === 0) {
                    // Se um dos termos principais não bateu em nada, penaliza fortemente
                    $score = -100;
                    break;
                }
                $score += $tokenScore;
            }
        }

        if ($score > 0) {
            $locList = array_filter(explode(' | ', (string)$r['locations']));
            $results[] = [
                'id'           => (int)$r['id'],
                'name'         => $r['name'],
                'category'     => $r['category'],
                'description'  => $r['description'] ?: '',
                'price'        => (float)$r['price'],
                'price_fmt'    => money($r['price']),
                'duration_min' => (int)$r['duration_min'],
                'pros'         => $r['pro_names'] ?: 'Equipe especializada',
                'salon_name'   => $r['salon_name'],
                'salon_slug'   => $r['salon_slug'],
                'location'     => reset($locList) ?: ($r['salon_address'] ?: ''),
                'color'        => $r['primary_color'],
                'book_url'     => url($r['salon_slug'] . '/agendar?servico=' . $r['id']),
                'score'        => $score,
            ];
        }
    }

    usort($results, fn($a, $b) => $b['score'] <=> $a['score'] ?: ($a['price'] <=> $b['price']));
    $results = array_slice($results, 0, $limit);

    // Também busca profissionais correspondentes
    $prosOut = [];
    if ($tokens) {
        $pWhere  = 'p.active=1 AND s.active=1';
        $pParams = [];
        if ($salonId !== null) {
            $pWhere .= ' AND p.salon_id=?';
            $pParams[] = $salonId;
        }
        foreach (all("SELECT p.*, s.name salon_name, s.slug salon_slug, s.address salon_address
                      FROM professionals p JOIN salons s ON s.id=p.salon_id WHERE $pWhere", $pParams) as $p) {
            $hay = search_norm($p['name'] . ' ' . $p['role_title'] . ' ' . $p['specialties'] . ' ' . $p['work_location'] . ' ' . $p['location_city']);
            $matched = false;
            foreach ($expanded as $orig => $syns) {
                foreach ($syns as $syn) {
                    if (has_word_match($hay, $syn)) { $matched = true; break 2; }
                }
            }
            if ($matched) {
                $prosOut[] = [
                    'id'         => (int)$p['id'],
                    'name'       => $p['name'],
                    'role'       => $p['role_title'] ?: 'Especialista',
                    'specialties'=> $p['specialties'] ?: '',
                    'photo'      => img_src($p['photo']),
                    'initials'   => initials($p['name']),
                    'location'   => trim(($p['work_location'] ?: $p['salon_address']) . ($p['location_city'] ? ' · ' . $p['location_city'] : '')),
                    'salon_name' => $p['salon_name'],
                    'url'        => url($p['salon_slug'] . '/agendar'),
                ];
            }
        }
    }

    return [
        'query'         => $rawQuery,
        'services'      => $results,
        'professionals' => array_slice($prosOut, 0, 4),
    ];
}
