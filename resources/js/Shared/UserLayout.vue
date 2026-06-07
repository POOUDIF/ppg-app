<template>
  <div id="wrapper">
    <Sidebar />
    <div id="content-wrapper" class="d-flex flex-column">
      <div id="content">
        <Navbar />
        <main>
          <div class="container-fluid py-3">
            <slot />
          </div>
        </main>
      </div>
      <Footer />
    </div>
  </div>
</template>

<script>
import Sidebar from "@/components/admin/Sidebar";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";

export default {
  components: { Sidebar, Navbar, Footer },
};
</script>

<style>
body.modal-open {
  overflow: scroll !important;
}
</style>
