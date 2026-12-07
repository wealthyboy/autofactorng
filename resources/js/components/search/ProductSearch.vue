<template>
    <form method="get" action="/search" class="input-group position-relative w-100  rounded-start mb-0 mt-md-3">
          
        <input type="text" class="form-control search-products rounded-start" placeholder="Find Parts and Products"
            aria-label="Find Parts and Products" aria-describedby="button-addon1" @input="autoComplete" required="required"
            v-model="query" @focus="handleFocus" @blur="isTyping = false" name="q" />
              
            <div v-if="isTyping"  class="d-flex align-items-center position-absolute  search-spinner right-0 px-2">
                <div class="spinner-border spinner-border-md text-secondary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>

            <button type="submit" class="btn btn-light border px-3 d-flex align-items-center" style="z-index: 2;height: 46px;right: 0; ">
                <img src="/images/utils/icon-search-20x20.svg" alt="Search" width="15" height="15" class="me-2" />
                <span class="fw-semibold bold">Search </span>
            </button>
           <div v-if="query" @click="cancel" :class="'coverlay' + ' ' + dBlock"></div>

            <template
            v-if="(typeof categories !== 'undefined') && categories.length || (typeof products !== 'undefined') && products.length && !noProducts">
                <div v-if="query" :class="[categories.length || products.length ? ' ' : dNone]"
                    class="dropdown-items position-absolute rounded-start">
                    <ul class="mt-4 p-0">
                        <li v-if="categories.length" class="px-3 fw-bold">Categories</li>
                        <li v-for="category in categories" :key="'category-' + category.id">
                            <a class="py-3 no-hover" :href="category.link"><div class="w-100 category-link">{{ category.name }}</div></a>
                        </li>
                        <li v-if="products.length" class="px-3 fw-bold">Products</li>
                        <li v-for="product in products" :key="'product-' + product.id" role="button">
                            <a class="py-3 no-hover d-flex align-items-center" :href="product.link">
                                <img :src="product.image" :alt="product.name" width="44" height="44" style="object-fit:contain;margin:0 12px" />
                                <div class="w-100 category-link">{{ product.name }}</div>
                            </a>
                        </li>
                    </ul>
                </div>
            </template>

         <template
            v-if="noProducts">
            <div  v-if="query" 
                class="dropdown-items position-absolute rounded-start">
                <ul class="mt-4 p-0">
                    <li>
                       <div class="fw-bold mb-1 button px-5">Can't find it? Check our menu for more options!</div>
                    </li>
                </ul>
            </div>
        </template>


    </form>
</template>
<script>
import { ref } from "vue";
import http from "../../utils/httpService";

export default {
    setup() {
        const query = ref(null);
        const categories = ref([]);
        const products = ref([]);
        const noProducts = ref(false);

        const dNone = ref("d-none");
        const dBlock = ref("");
        const isEmpty = ref(true);
        const isTyping = ref(false)

        function debounce(fn, delay) {
            let timeout;
            return function (...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    fn.apply(this, args);
                }, delay);
            };
        }

        let sequence = 0;
        async function autoCompleteRaw () {
            const requestId = ++sequence;
            const q = (query.value || '').trim();
            if (!q) { cancel(); isTyping.value = false; return; }
            noProducts.value = false;
            isTyping.value = true;
            try {
                const { data: res } = await http.get('/auto-complete', { params: { q } });
                if (requestId !== sequence || q !== (query.value || '').trim()) return;
                categories.value = res.categories || [];
                products.value = res.products || [];
                noProducts.value = !categories.value.length && !products.value.length;
                dBlock.value = 'd-block';
            } catch (error) {
                if (requestId === sequence) { categories.value = []; products.value = []; noProducts.value = false; }
            } finally { if (requestId === sequence) isTyping.value = false; }
        }
        const debouncedSearch = debounce(autoCompleteRaw, 250);
        function autoComplete() {
            ++sequence;
            if (!(query.value || '').trim()) { cancel(); isTyping.value = false; return; }
            isTyping.value = true;
            debouncedSearch();
        }

        function handleFocus() {
            if ((query.value || '').trim()) autoComplete();
        }
        function cancel() {
            ++sequence;
            categories.value = [];
            products.value = [];
            noProducts.value = false;
            dBlock.value = '';
            isEmpty.value = null;
            isTyping.value = false;
            $("html, body").css({ overflow: 'auto', height: 'auto' });
        }

        function getSearchedName(t, n) {
            const pathname = new URL(location.href).pathname;
            let prev_url = pathname.split("/");

            window.history.pushState({}, "Search ", "/search");
            const url = new URL(location.href);
            url.searchParams.set("q", n);
            url.searchParams.set("t", new Date().getTime());
            window.history.pushState({}, "", url);

            //if (prev_url[1] != "products") {
            // location.href = url;
            // }

            query.value = n;
            categories.value = [];
            products.value = [];
            dBlock.value = "";
            $("html, body").css({
                overflow: "auto",
                height: "auto",
            });

            location.href = url;
        }

        return {
            isTyping,
            autoComplete,
            query,
            categories,
            products,
            getSearchedName,
            dNone,
            dBlock,
            cancel,
            isEmpty,
            handleFocus,
            noProducts
        };
    },
};
</script>
<style scoped>
input.search-products {
    padding-left: 1rem;
    font-size: 14px;
}

.search-spinner {
    z-index: 300;
    right: 95px;
    top: 12px;
}

@media (max-width: 767px) {

.search-spinner {
    z-index: 300;
    right: 73px;
    top: 12px;
}

   
}


</style>

