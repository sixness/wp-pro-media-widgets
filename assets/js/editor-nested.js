/* WP Pro Media Widgets for Elementor — lets Elementor's editor put containers inside Scroll Scenes */
(function () {
  'use strict';
  var done = false;
  function register() {
    if (done || !window.elementor || typeof elementor.modules.elements.types.NestedElementBase !== 'function') return; // a promise until Elementor has loaded it
    done = true;
    class ScrollScenes extends elementor.modules.elements.types.NestedElementBase {
      getType() { return 'wppmw-scroll-scenes'; }
    }
    elementor.elementsManager.registerElementType(new ScrollScenes());
  }
  elementorCommon.elements.$window.on('elementor/nested-element-type-loaded', register);
  register();
})();
