import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import type ItemList from 'flarum/common/utils/ItemList';
import LinkButton from 'flarum/common/components/LinkButton';
import type Mithril from 'mithril';
import { MuralWidget, registerWidgets, widgetPlaced } from './widgets';

export { default as extend } from './extend';

/*
 * forum.js is loaded on every page, so it only wires things up: the nav link
 * and the little live picture in the sidebar (an <img> of a server-drawn PNG,
 * no canvas code). The routes are in extend.ts.
 */

app.initializers.add('ernestdefoe/mural', () => {
  // String form: IndexSidebar lives in a lazy chunk, and extending an imported copy patches one core never renders.
  extend('flarum/forum/components/IndexSidebar', 'navItems', function (items: ItemList<Mithril.Children>) {
    if (!app.forum.attribute('muralCanView') || !app.forum.attribute('muralNav')) return;
    items.add(
      'mural',
      LinkButton.component({ href: app.route('mural'), icon: 'fas fa-palette' }, app.translator.trans('ernestdefoe-mural.forum.nav')),
      78
    );
  });

  // The stock-sidebar picture: stands down where a widget host places it instead, and on the mural's own pages.
  extend('flarum/forum/components/IndexSidebar', 'items', function (items: ItemList<Mithril.Children>) {
    if (!app.forum.attribute('muralCanView') || !app.forum.attribute('muralWidget') || widgetPlaced()) return;
    if (String(app.current.get('routeName') || '').startsWith('mural')) return;
    items.add('muralWidget', <MuralWidget compact />, -50);
  });

  registerWidgets();
});
