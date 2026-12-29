import app from 'flarum/admin/app';
import { registerEditorWidgets } from '../common/fofWidgets';

export { default as extend } from './extend';

app.initializers.add('ernestdefoe-mural', () => {
  // FoF's layout editor lists only widgets the admin registers too.
  registerEditorWidgets(app, 'ernestdefoe-mural', [
    { key: 'muralLive', icon: 'fas fa-palette', title: () => app.translator.trans('ernestdefoe-mural.admin.widgets.live') },
  ]);
});
