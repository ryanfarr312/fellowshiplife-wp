export default function elementorWidget(
  elementor: any,
  options: any,
  create: Function,
  destroy: Function = () => {}
) {
  return elementor.modules.controls.BaseData.extend({
    onReady() {
      const self = this;
      const controlContainer = this.ui.contentEditable.prevObject[0].querySelector(
        options.controlSelector
      );

      const attachWidget = (widgetContainer: Element | null) => {
        if (!widgetContainer) {
          return;
        }

        self.leadinWidget = create(
          controlContainer,
          widgetContainer,
          (args: any) => self.setValue(args)
        );
      };

      const widgetContainer = this.options.element.$el[0].querySelector(
        options.containerSelector
      );

      if (widgetContainer) {
        attachWidget(widgetContainer);
      } else {
        //@ts-expect-error global
        window.elementorFrontend.hooks.addAction(
          `frontend/element_ready/${options.widgetName}.default`,
          (element: HTMLElement[]) => {
            attachWidget(element[0].querySelector(options.containerSelector));
          }
        );
      }
    },
    saveValue(props: any) {
      this.setValue(props);
    },
    onBeforeDestroy() {
      //@ts-expect-error global
      window.elementorFrontend.hooks.removeAction(
        `frontend/element_ready/${options.widgetName}.default`
      );

      // The widget can be torn down before it ever rendered, when the preview has
      // not drawn the container yet. Destroying unconditionally threw inside
      // Marionette's destroy chain, which left the panel unable to reopen the
      // control until the editor was reloaded.
      if (!this.leadinWidget) {
        return;
      }

      destroy(this.leadinWidget);
      this.leadinWidget = null;
    },
  });
}
