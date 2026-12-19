import Extend from 'flarum/common/extenders';

/* The canvas, the gallery and the moderation tools are one chunk (paint), fetched when first opened. */
const page = (name: 'MuralPage' | 'GalleryPage' | 'SeasonPage') => () =>
  import('./paint').then(async (paint) => (await paint.loadCore(), { default: paint[name] }));

export default [
  new Extend.Routes()
    .add('mural', '/mural', page('MuralPage'))
    .add('mural.seasons', '/mural/seasons', page('GalleryPage'))
    .add('mural.season', '/mural/seasons/:number', page('SeasonPage')),
];
