<script>
export default {
  data() {
    return {
      // list view
      users: [],
      loading: true,
      error: '',

      // modal and details
      selectedUser: null,
      weatherDetails: null,
      modalInstance: null,
    };
  },
  watch: {
    users(value) {
      console.log(value);
    }
  },
  created() {
    this.fetchUsers();
  },
  methods: {
    // TODO: implement axios APi so i dont have to manually check and parse
    // IGNORE BELOW THIS IS ME LEARNING A BIT
    // In methods: {}, an async function is just a normal method that returns a Promise.
    // You can use await inside it; Vue’s reactivity updates as soon as you mutate state after each await.
    async fetchUsers() {
      try {
        // relative to the API container: http://localhost/api/users
        let apiResponse = await fetch('http://localhost/');
        if (!apiResponse.ok) throw new Error('Failed to load users');
        let jsonData = await apiResponse.json();
        this.users = jsonData['users'] ?? [];

      } catch (e) {
        this.error = e.message || 'Error loading users';
      } finally {
        this.loading = false;
      }
    },
    iconUrl(weatherIcon) {
      return weatherIcon ? 'https://openweathermap.org/img/wn/'+weatherIcon+'@2x.png' : '';
    },
    //TODO:: Maybe the user click should check if the Cached value exists FIRST before trying to go through the api/controller/Service/ETC
    async openUser(user) {
      //below is used for the MODAL!
      this.selectedUser = user;
      this.weatherDetails = null;

      // lazy-init Bootstrap modal via template ref
      if (!this.modalInstance && window.bootstrap && this.$refs.modalEl) {
        this.modalInstance = new window.bootstrap.Modal(this.$refs.modalEl, {
          backdrop: true,
          keyboard: true,
        });
      }
      this.modalInstance && this.modalInstance.show();

      let apiWeatherDetailsResponse = await fetch('http://localhost/users/'+user.id+'/weather');
      if (!apiWeatherDetailsResponse.ok) throw new Error('Failed to load weather details');
      let jsonData = await apiWeatherDetailsResponse.json();
      console.log(jsonData);
      this.weatherDetails = jsonData ?? null;
    },

    getLatestWeatherForSpecificUser(){
      console.log('UPDATED DATA');
    },
    formatIsoTime(iso) {
      if (!iso) return '—';
      const d = new Date(iso);
      if (isNaN(d)) return '—';
      return new Intl.DateTimeFormat('en-US', {
        timeZone: 'America/New_York',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
      }).format(d) + ' ET';
    },
    closeModal() {
      if (this.modalInstance) this.modalInstance.hide();
      this.selectedUser = null;
      this.detail = null;
      this.modalError = '';
    },
    // METHODS BELOW TO HELP TEST AND CONFIRM MY CACHING
    msSince(iso) {
      if (!iso) return Number.POSITIVE_INFINITY;
      const t = new Date(iso).getTime();
      if (Number.isNaN(t)) return Number.POSITIVE_INFINITY;
      return Date.now() - t;
    },

    isFresh(iso) {
      return this.msSince(iso) <= 3600_000; // ≤ 1 hour
    },

    // Heuristic: if older than 5s but still within 1h, it's probably from cache
    isCached(iso) {
      const delta = this.msSince(iso);
      return delta > 5_000 && delta <= 3600_000;
    },

    isStaleOverHour(iso) {
      return this.msSince(iso) > 3600_000;
    },
  }
};
</script>

<template>
  <main class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="h3 m-0">Users &amp; Weather</h1>
      <button class="btn btn-outline-secondary btn-sm" @click="fetchUsers">Refresh</button>
    </div>

    <div v-if="loading" class="alert alert-info">Loading users…</div>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>

    <!-- TODO:: Could add another safety check here if no data/empty data etc. -->
    <div v-else class="row g-3">
      <div v-for="u in users" :key="u.id" class="col-12 col-sm-6 col-md-4">
        <div class="card h-100 shadow-sm">
          <div class="card-body d-grid gap-1">
            <div class="d-flex align-items-center justify-content-between">
              <h2 class="h6 card-title mb-0 text-truncate" :title="u.name">{{ u.name }}</h2>
              <span class="badge text-bg-light">#{{ u.id }}</span>
            </div>
            
            <div class="d-flex">
              <div class="alert alert-warning py-1 px-2 mb-0">Longitude: {{ u.longitude }}</div>
              <div class="alert alert-warning py-1 px-2 mb-0">Latitude: {{ u.latitude }}</div>
            </div>

            <button class="btn btn-primary mt-1" @click="openUser(u)">View Weather Details</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Bootstrap Modal -->
    <div class="modal fade" tabindex="-1" ref="modalEl">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ selectedUser ? selectedUser.name : 'User' }}</h5>
            <button type="button" class="btn-close" @click="closeModal" aria-label="Close"></button>
          </div>

          <div class="modal-body">

            <template v-if="this.weatherDetails == null">
              <div class="alert alert-info">Loading Weather Data...</div>
            </template>

            <template v-else>
              <div class="d-flex align-items-start gap-3">
                <div class="display-4 fw-bold">{{ Math.round(weatherDetails?.temp ?? 0) }}°</div>
                <div class="flex-grow-1">
                  <div class="d-flex align-items-center gap-2 mb-1">
                    <img v-if="weatherDetails?.icon" :src="iconUrl(weatherDetails?.icon)" alt="" width="48" height="48" />
                    <span class="fw-semibold">
                      {{ weatherDetails?.condition }} — {{ weatherDetails?.description }}
                    </span>
                  </div>
                  <div class="row row-cols-2 g-2">
                    <div><small class="text-secondary">Feels like:</small> {{ weatherDetails?.feels_like }}°</div>
                    <div><small class="text-secondary">Humidity:</small> {{ weatherDetails?.humidity }}%</div>
                    <div><small class="text-secondary">Wind:</small> {{ weatherDetails?.wind_speed }} m/s</div>
                    <div>
                      <small class="text-secondary">Updated:</small> {{ weatherDetails?.updated_at ?? '—' }}
                    </div>
                  </div>
                </div>
              </div>

              <div>
                <small class="text-secondary">Updated:</small>
                Updated: {{ formatIsoTime(weatherDetails?.updated_at) }}
                <span v-if="isCached(weatherDetails?.updated_at)" class="badge text-bg-secondary ms-2">cached</span>
                <span v-if="isStaleOverHour(weatherDetails?.updated_at)" class="badge text-bg-warning ms-1">stale &gt;1h</span>
              </div>

            </template>
          </div>

          <div class="modal-footer justify-content-between">
            <button class="btn btn-primary" @click="getLatestWeatherForUser(u.id)" disabled>Get Latest Weather</button>
            <button class="btn btn-secondary" @click="closeModal">Close</button>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>