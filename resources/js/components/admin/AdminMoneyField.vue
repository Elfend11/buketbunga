<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    fieldId: { type: String, required: true },
    name: { type: String, required: true },
    label: { type: String, required: true },
    value: { type: String, default: '0' },
    min: { type: String, default: '0' },
    step: { type: String, default: '1000' },
    required: { type: String, default: 'false' },
    error: { type: String, default: '' },
});

const amount = ref(props.value);
const required = computed(() => props.required === 'true');
const formattedAmount = computed(() => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(amount.value) || 0));
</script>

<template>
    <label class="admin-money-field">
        <span>{{ label }}<span v-if="required" class="admin-required-mark"> *</span></span>
        <span class="admin-money-control">
            <span aria-hidden="true">Rp</span>
            <input
                :id="fieldId"
                v-model="amount"
                type="number"
                :name="name"
                :min="min"
                :step="step"
                :required="required"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="error ? `${fieldId}-error` : undefined"
            >
        </span>
        <small class="admin-money-preview">Pratinjau: {{ formattedAmount }}</small>
        <small v-if="error" :id="`${fieldId}-error`" class="admin-field-error">{{ error }}</small>
    </label>
</template>
