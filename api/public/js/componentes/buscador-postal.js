/**
 * @fileoverview Componente Reutilizable de Búsqueda de Códigos Postales y Catálogo SEPOMEX
 * @description Proporciona servicios cliente centralizados, caché en memoria y utilidades
 *              para la consulta georreferenciada de códigos postales, municipios y asentamientos
 *              del catálogo nacional SEPOMEX para todos los formularios de la plataforma Reto Iguana ITNN.
 * @module RetoIguana/BuscadorPostal
 * @author Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit
 * @version 1.0.0
 */

(function (window) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    /**
     * @namespace BuscadorPostal
     * @description Motor cliente de geocodificación postal y resolución de domicilios.
     */
    const BuscadorPostal = {
        /**
         * @property {string} endpointBase - Endpoint base de la API SEPOMEX interna.
         */
        endpointBase: (window.API_URL || '/api') + '/catalogos',

        /**
         * @property {Map<string, Array<Object>>} cache - Caché en memoria para evitar peticiones redundantes.
         */
        cache: new Map(),

        /**
         * Consulta los asentamientos asociados a un código postal exacto de 5 dígitos.
         * @async
         * @function buscarPorCodigoPostal
         * @param {string|number} cp - Código postal mexicano (5 dígitos).
         * @returns {Promise<Array<Object>>} Lista de asentamientos encontrados.
         * @throws {Error} Si la respuesta de red falla.
         */
        buscarPorCodigoPostal: async function (cp) {
            const cleanCp = String(cp || '').trim();
            if (!/^\d{5}$/.test(cleanCp)) {
                return [];
            }

            const cacheKey = 'cp_' + cleanCp;
            if (this.cache.has(cacheKey)) {
                return this.cache.get(cacheKey);
            }

            try {
                const res = await fetch(`${this.endpointBase}/codigo-postal/${encodeURIComponent(cleanCp)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!res.ok) {
                    if (res.status === 404) return [];
                    throw new Error('Error al consultar el código postal (' + res.status + ')');
                }

                const data = await res.json();
                const lista = Array.isArray(data) ? data : (data.asentamientos || data.data || []);
                this.cache.set(cacheKey, lista);
                return lista;
            } catch (err) {
                console.error('[BuscadorPostal] Error en consulta por CP:', err);
                return [];
            }
        },

        /**
         * Realiza una búsqueda flexible por nombre de asentamiento, municipio o código postal.
         * @async
         * @function buscarPorTermino
         * @param {string} termino - Texto de búsqueda ingresado por el usuario.
         * @param {number} [limite=20] - Máximo número de resultados a devolver.
         * @returns {Promise<Array<Object>>} Lista de coincidencias.
         */
        buscarPorTermino: async function (termino, limite = 20, extraParams = {}) {
            const query = String(termino || '').trim();
            const estado = String(extraParams?.estado || '').trim();
            const municipio = String(extraParams?.municipio || '').trim();

            if (query.length < 2 && !estado && !municipio) {
                return [];
            }

            const cacheKey = 'uni_' + [query.toLowerCase(), estado.toLowerCase(), municipio.toLowerCase(), limite].join('|');
            if (this.cache.has(cacheKey)) {
                return this.cache.get(cacheKey);
            }

            try {
                const baseUrl = window.BASE_URL || '';
                const params = new URLSearchParams({ limite: String(limite) });
                if (/^\d{5}$/.test(query)) params.set('codigo_postal', query);
                if (query) {
                    params.set('q', query);
                    params.set('termino', query);
                }
                if (estado) params.set('estado', estado);
                if (municipio) params.set('municipio', municipio);

                const url = `${baseUrl}/dashboard/ubicaciones/buscar?${params.toString()}`;
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!res.ok) {
                    if (/^\d{5}$/.test(query)) {
                        return this.buscarPorCodigoPostal(query);
                    }
                    const fallbackUrl = `${this.endpointBase}/asentamientos/buscar?q=${encodeURIComponent(query)}&limit=${limite}`;
                    const resFb = await fetch(fallbackUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!resFb.ok) return [];
                    const dataFb = await resFb.json();
                    return Array.isArray(dataFb) ? dataFb : (dataFb.resultados || dataFb.asentamientos || dataFb.data || []);
                }

                const data = await res.json();
                const lista = Array.isArray(data) ? data : (data.resultados || data.asentamientos || data.data || []);
                this.cache.set(cacheKey, lista);
                return lista;
            } catch (err) {
                console.error('[BuscadorPostal] Error en búsqueda unificada:', err);
                return [];
            }
        },

        /**
         * Obtiene la lista de municipios pertenecientes a un estado.
         * @async
         * @function obtenerMunicipiosPorEstado
         * @param {string} estado - Nombre de la entidad federativa (ej. 'Nayarit').
         * @returns {Promise<Array<string>>} Nombres de los municipios ordenados alfabéticamente.
         */
        obtenerMunicipiosPorEstado: async function (estado) {
            const cleanEstado = String(estado || '').trim();
            if (!cleanEstado) return [];

            const cacheKey = 'mun_' + cleanEstado.toLowerCase();
            if (this.cache.has(cacheKey)) {
                return this.cache.get(cacheKey);
            }

            try {
                const url = `${this.endpointBase}/municipios?estado=${encodeURIComponent(cleanEstado)}`;
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!res.ok) return [];

                const data = await res.json();
                const lista = Array.isArray(data) ? data : (data.municipios || data.data || []);
                this.cache.set(cacheKey, lista);
                return lista;
            } catch (err) {
                console.error('[BuscadorPostal] Error al obtener municipios:', err);
                return [];
            }
        },

        /**
         * Obtiene los asentamientos pertenecientes a un municipio y estado específicos.
         * @async
         * @function obtenerAsentamientosPorMunicipio
         * @param {string} estado - Nombre del estado.
         * @param {string} municipio - Nombre del municipio o alcaldía.
         * @returns {Promise<Array<Object>>} Lista de asentamientos con C.P. y tipo.
         */
        obtenerAsentamientosPorMunicipio: async function (estado, municipio) {
            const cleanEstado = String(estado || '').trim();
            const cleanMunicipio = String(municipio || '').trim();
            if (!cleanEstado || !cleanMunicipio) return [];

            const cacheKey = 'asent_' + cleanEstado.toLowerCase() + '_' + cleanMunicipio.toLowerCase();
            if (this.cache.has(cacheKey)) {
                return this.cache.get(cacheKey);
            }

            try {
                const url = `${this.endpointBase}/asentamientos?estado=${encodeURIComponent(cleanEstado)}&municipio=${encodeURIComponent(cleanMunicipio)}`;
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!res.ok) return [];

                const data = await res.json();
                const lista = Array.isArray(data) ? data : (data.asentamientos || data.data || []);
                this.cache.set(cacheKey, lista);
                return lista;
            } catch (err) {
                console.error('[BuscadorPostal] Error al obtener asentamientos del municipio:', err);
                return [];
            }
        },

        /**
         * Genera un resumen legible y estandarizado de una ubicación geográfica.
         * @function formatearDomicilioResumen
         * @param {Object} asentamiento - Objeto con datos del asentamiento.
         * @param {string} [asentamiento.asentamiento] - Nombre de la colonia / localidad.
         * @param {string} [asentamiento.tipo_asentamiento] - Tipo (Colonia, Fraccionamiento, Ejido, etc.).
         * @param {string} [asentamiento.codigo_postal] - Código postal.
         * @param {string} [asentamiento.municipio] - Municipio.
         * @param {string} [asentamiento.estado] - Estado.
         * @returns {string} Resumen en formato "COL. CENTRO, C.P. 63440, ACAPONETA, NAYARIT".
         */
        formatearDomicilioResumen: function (asentamiento) {
            if (!asentamiento) return '';
            const partes = [];

            if (asentamiento.asentamiento) {
                const tipo = asentamiento.tipo_asentamiento ? `${asentamiento.tipo_asentamiento} ` : '';
                partes.push(`${tipo}${asentamiento.asentamiento}`.trim().toUpperCase());
            }

            if (asentamiento.codigo_postal) {
                partes.push(`C.P. ${asentamiento.codigo_postal}`);
            }

            if (asentamiento.municipio) {
                partes.push(asentamiento.municipio.toUpperCase());
            }

            if (asentamiento.estado) {
                partes.push(asentamiento.estado.toUpperCase());
            }

            return partes.join(', ');
        },

        /**
         * Limpia la memoria caché de consultas geográficas.
         * @function limpiarCache
         * @returns {void}
         */
        limpiarCache: function () {
            this.cache.clear();
        }
    };

    // Publicación en el espacio de nombres institucional
    window.RetoIguana.BuscadorPostal = BuscadorPostal;

    // Retrocompatibilidad global
    window.buscarPorCodigoPostal = BuscadorPostal.buscarPorCodigoPostal.bind(BuscadorPostal);
    window.buscarPorTermino = BuscadorPostal.buscarPorTermino.bind(BuscadorPostal);
    window.obtenerMunicipiosPorEstado = BuscadorPostal.obtenerMunicipiosPorEstado.bind(BuscadorPostal);
    window.obtenerAsentamientosPorMunicipio = BuscadorPostal.obtenerAsentamientosPorMunicipio.bind(BuscadorPostal);
    window.formatearDomicilioResumen = BuscadorPostal.formatearDomicilioResumen.bind(BuscadorPostal);

})(window);
