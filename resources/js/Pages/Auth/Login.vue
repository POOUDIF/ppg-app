<template>
  <Layout>
    <FlashMsg />
    <div class="card o-hidden border-0 shadow-lg">
      <div class="card-body p-0">
        <div class="row">
          <div class="col">
            <div class="p-5">
              <div class="text-center mb-4">
                <h1 class="h3 text-gray-900 font-weight-bold">PPG Bekasi Barat</h1>
                <p class="text-muted small">Sistem Informasi Manajemen</p>
              </div>

              <b-form @submit.prevent="onSubmit">
                <b-form-group
                  label-for="email"
                  :invalid-feedback="$page.errors.email ? $page.errors.email[0] : ''"
                  :state="$page.errors.email ? false : null"
                >
                  <b-form-input
                    id="email"
                    v-model="form.email"
                    type="email"
                    placeholder="Email"
                    :state="$page.errors.email ? false : null"
                    required
                  />
                </b-form-group>

                <b-form-group
                  label-for="password"
                  :invalid-feedback="$page.errors.password ? $page.errors.password[0] : ''"
                  :state="$page.errors.password ? false : null"
                >
                  <b-form-input
                    id="password"
                    type="password"
                    v-model="form.password"
                    placeholder="Password"
                    :state="$page.errors.password ? false : null"
                    required
                  />
                </b-form-group>

                <b-form-checkbox v-model="form.remember" class="mb-3">Ingat Saya</b-form-checkbox>

                <b-button class="btn-block" type="submit" variant="primary" :disabled="loading">
                  {{ loading ? 'Memproses...' : 'Masuk' }}
                </b-button>

                <div class="text-center mt-3">
                  <inertia-link :href="route(__forgetPassword)" class="small text-muted">
                    Lupa password?
                  </inertia-link>
                </div>
              </b-form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>

<script>
import Layout from "@/Shared/LoginLayout";
import FlashMsg from "@/components/Alert";

export default {
  metaInfo: { title: "Login — PPG Bekasi Barat" },
  components: { Layout, FlashMsg },
  props: ["__forgetPassword"],
  data() {
    return {
      loading: false,
      form: { email: "", password: "", remember: false },
    };
  },
  methods: {
    onSubmit() {
      this.loading = true;
      this.$inertia.post("/login", this.form, {
        onFinish: () => { this.loading = false; this.form.password = ""; },
      });
    },
  },
};
</script>
