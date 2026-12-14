<!--
    The wilaya, the daira and the commune of an address, with a search. Vue 3.

    <TerritorySelect lang="fr" src="/algeria-territory.json" @change="(territory) => console.log(territory)" />

    The form sends the fields wilaya (code), daira (id) and commune (id).
    The change event gives {wilaya, daira, commune}, with the names in fr, en and ar.
-->
<script setup>
import { computed, onMounted, reactive, ref, shallowRef } from 'vue';

const props = defineProps({
    lang: { type: String, default: 'fr' },
    src: { type: String, default: '/algeria-territory.json' },
});
const emit = defineEmits(['change']);

const LABELS = {
    fr: { search: 'Rechercher une commune', wilaya: 'Wilaya', daira: 'Daïra', commune: 'Commune', choose: 'Choisir' },
    en: { search: 'Search for a commune', wilaya: 'Wilaya', daira: 'Daira', commune: 'Commune', choose: 'Choose' },
    ar: { search: 'ابحث عن بلدية', wilaya: 'الولاية', daira: 'الدائرة', commune: 'البلدية', choose: 'اختر' },
};

// "béjaïa" finds "Béjaïa", and "الاغواط" finds "الأغواط".
const normalize = (text) => text.normalize('NFKD').replace(/\p{M}/gu, '').toLowerCase()
    .replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[^\p{L}\p{N}]+/gu, ' ').trim();

// The communes whose name contains the text, the names that start with the text first.
const searchCommunes = (wilayas, text, limit = 8) => {
    const query = normalize(text);
    if (query.length < 2) {
        return [];
    }
    const found = [];
    wilayas.forEach((wilaya) => wilaya.dairas.forEach((daira) => daira.communes.forEach((commune) => {
        const positions = Object.values(commune.name).map((name) => normalize(name).indexOf(query)).filter((position) => position >= 0);
        if (positions.length > 0) {
            found.push({ wilaya, daira, commune, position: Math.min(...positions) });
        }
    })));

    return found.sort((a, b) => a.position - b.position).slice(0, limit);
};

const wilayas = shallowRef([]);
const selected = reactive({ wilaya: '', daira: '', commune: '' });
const search = ref('');

const labels = computed(() => LABELS[props.lang] ?? LABELS.fr);
const results = computed(() => searchCommunes(wilayas.value, search.value));
const wilaya = computed(() => wilayas.value.find(({ code }) => code === selected.wilaya));
const daira = computed(() => wilaya.value?.dairas.find(({ id }) => id === selected.daira));
const commune = computed(() => daira.value?.communes.find(({ id }) => id === selected.commune));

onMounted(async () => {
    const response = await fetch(props.src);
    if (!response.ok) {
        throw new Error(`TerritorySelect: the server answered ${response.status}.`);
    }
    wilayas.value = await response.json();
});

const select = (next) => {
    Object.assign(selected, { wilaya: '', daira: '', commune: '' }, next);
    emit('change', {
        wilaya: wilaya.value ? { code: wilaya.value.code, name: wilaya.value.name } : null,
        daira: daira.value ? { id: daira.value.id, name: daira.value.name } : null,
        commune: commune.value ?? null,
    });
};

const choose = (result) => {
    select({ wilaya: result.wilaya.code, daira: result.daira.id, commune: result.commune.id });
    search.value = '';
};
</script>

<template>
    <div class="territory-select" :dir="lang === 'ar' ? 'rtl' : 'ltr'">
        <label>
            <span>{{ labels.search }}</span>
            <input v-model="search" type="search" autocomplete="off">
        </label>
        <ul v-if="results.length > 0">
            <li v-for="result in results" :key="result.commune.id">
                <button type="button" @click="choose(result)">
                    {{ result.commune.name[lang] }} ({{ result.wilaya.code }} - {{ result.wilaya.name[lang] }})
                </button>
            </li>
        </ul>
        <label>
            <span>{{ labels.wilaya }}</span>
            <select v-model="selected.wilaya" name="wilaya" :disabled="wilayas.length === 0" @change="select({ wilaya: selected.wilaya })">
                <option value="">{{ labels.choose }}</option>
                <option v-for="item in wilayas" :key="item.code" :value="item.code">{{ item.code }} - {{ item.name[lang] }}</option>
            </select>
        </label>
        <label>
            <span>{{ labels.daira }}</span>
            <select v-model="selected.daira" name="daira" :disabled="!wilaya" @change="select({ wilaya: selected.wilaya, daira: selected.daira })">
                <option value="">{{ labels.choose }}</option>
                <option v-for="item in wilaya?.dairas" :key="item.id" :value="item.id">{{ item.name[lang] }}</option>
            </select>
        </label>
        <label>
            <span>{{ labels.commune }}</span>
            <select v-model="selected.commune" name="commune" :disabled="!daira" @change="select({ ...selected })">
                <option value="">{{ labels.choose }}</option>
                <option v-for="item in daira?.communes" :key="item.id" :value="item.id">{{ item.name[lang] }}</option>
            </select>
        </label>
    </div>
</template>
