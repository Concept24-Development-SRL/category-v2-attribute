import ElementUI from 'element-ui';
import 'element-ui/lib/theme-chalk/index.css';
import locale from 'element-ui/lib/locale/lang/en'

Nova.booting((Vue, router, store) => {
    Vue.use(ElementUI, { locale })
    Vue.component('full-width-field', require('./components/FullWidthField'))
    Vue.component('index-category-v2-attribute', require('./components/IndexField'))
    Vue.component('detail-category-v2-attribute', require('./components/DetailField'))
    Vue.component('form-category-v2-attribute', require('./components/FormField'))
})
