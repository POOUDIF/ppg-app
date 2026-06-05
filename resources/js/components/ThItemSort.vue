<template>
  <a href="#" @click="sorting">
    {{ title }}
    <span v-if="form.sort == itemkey" class="float-right">
      <i
        class="fas"
        :class="form.sortdir == 'asc' ? 'fa-caret-down' : 'fa-caret-up'"
      ></i>
    </span>
  </a>
</template>

<script>
export default {
  props: {
    title: {
      type: String,
      required: true,
    },
    itemkey: {
      type: String,
      required: true,
    },
    sort: {
      type: String,
      default: null,
    },
    sortdir: {
      type: String,
      default: null,
    },
  },
  data() {
    return {
      form: {
        sort: "",
        sortdir: "",
      },
    };
  },
  watch: {
    sort: function (newVal, oldVal) {
      this.form.sort = newVal;
    },
    sortdir: function (newVal, oldVal) {
      // watch it
      this.form.sortdir = newVal;
    },
  },
  mounted() {
    this.form.sort = this.sort;
    this.form.sortdir = this.sortdir;
  },
  methods: {
    sorting() {
      if (this.itemkey === this.form.sort) {
        if (this.form.sortdir === "desc") {
          this.form.sortdir = "";
          this.form.sort = "";
        } else {
          this.form.sortdir = "desc";
        }
      } else {
        this.form.sortdir = "asc";
        this.form.sort = this.itemkey;
      }

      this.$emit("sort:clicked", this.form);
    },
  },
};
</script>

<style>
</style>