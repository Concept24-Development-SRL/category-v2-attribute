import ElementUI from 'element-plus';
import 'element-plus/theme-chalk/index.css';
import 'element-plus/theme-chalk/dark/css-vars.css';
// import 'element-plus/theme-chalk/src/icon.scss';
import en from 'element-plus/es/locale/lang/en'

import FullWidthField from './components/FullWidthField'
import IndexField from './components/IndexField'
import DetailField from './components/DetailField'
import FormField from './components/FormField'

Nova.booting((app, store) => {
    app.use(ElementUI, { en })
    app.component('full-width-field', FullWidthField)
    app.component('index-category-v2-attribute', IndexField)
    app.component('detail-category-v2-attribute', DetailField)
    app.component('form-category-v2-attribute', FormField)
})
