/**
 * Asset Constants — Amazonia Theme
 *
 * Patrón: Asset Constants (Centralized Asset Management)
 * Uso:    import { ASSETS } from './constants/assets.js'
 *         ASSETS.logos.principal
 *         ASSETS.images.hero.desktop
 *         ASSETS.images.carousel[0]
 *         ASSETS.videos.intro
 */

// Variante offline: mismas claves que assets.js, imágenes servidas desde assets/img/offline.
const local = (f) => new URL("../../img/offline/" + f, import.meta.url).href;

export const ASSETS = {
  logos: {
    principal: "",
    blanco: "",
    negro: "",
    icono: "",
  },

  images: {
    hero: {
      desktop: "",
      mobile: "",
      tablet: "",
    },

    carousel: [
      local("FUNAMU35_tmwaub.jpg"),
      local("FUNAMU19_cgmy52.jpg"),
      local("FUNAMU16_dj6zu2.jpg"),
      local("FUNAMU13_of54yq.jpg"),
      local("FUNAMU06_xnwxvb.jpg"),
      local("19_aezi4l.jpg"),
      local("21_ayfwxf.jpg"),
      local("23_ai7u9h.jpg"),
      local("27_e00eug.jpg"),
      local("46_uu1j8o.jpg"),
    ],

    comunidades: {
      portada:
        local("bannerComunidad_wiite4.webp"),
      selva: "",
      artesanas:
        local("21_ayfwxf.webp"),
      login: "",
    },

    secciones: {
      quienesSomos: "",
      mision: "",
      productos: "",
      contacto: "",
    },

    iconos: {
      crafts: "",
      rainforest: "",
    },
  },

  videos: {
    intro: "",
    tutorial: "",
  },
};

if (typeof window !== "undefined") {
  window.AMAZONIA_ASSETS = ASSETS;

  /**
   * Resolver de imágenes por atributo.
   * Cualquier <img data-asset="images.comunidades.portada"> toma su src del slot
   * correspondiente en ASSETS si tiene URL (CDN); si el slot está vacío, se
   * conserva el src local del HTML como fallback. Funciona en todas las páginas.
   */
  var resolveAssets = function () {
    document.querySelectorAll("img[data-asset]").forEach(function (img) {
      var url = img
        .getAttribute("data-asset")
        .split(".")
        .reduce(function (o, k) {
          return o && o[k] != null ? o[k] : null;
        }, ASSETS);
      if (url) img.src = url;
    });
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", resolveAssets);
  } else {
    resolveAssets();
  }
}
