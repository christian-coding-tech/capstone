<div class="dashboard-campus-overlay" id="dashboardCampusModal" hidden aria-hidden="true">
    <section class="dashboard-campus-dialog" role="dialog" aria-modal="true" aria-labelledby="dashboardCampusTitle">
        <header class="dashboard-campus-heading">
            <div>
                <p class="dashboard-eyebrow"><i class="fa-solid fa-compass" aria-hidden="true"></i> Campus explorer</p>
                <h2 id="dashboardCampusTitle">3D navigation &amp; events</h2>
                <p>Choose an approved event to view its room or facility in the campus model.</p>
            </div>
            <button class="dashboard-campus-close" id="dashboardCampusClose" type="button" aria-label="Close 3D campus navigation">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <div class="dashboard-campus-layout">
            <section class="dashboard-campus-view" aria-label="Interactive campus model">
                <div class="model-frame" id="modelFrame">
                    <div class="model-glow" aria-hidden="true"></div>
                    <canvas id="threeCanvas" class="model-preview" data-lazy="true" aria-label="Interactive 3D campus model"></canvas>
                    <div class="model-loading" id="modelLoading">
                        <span class="model-loading-spinner" aria-hidden="true"></span>
                        <span class="model-loading-copy"><strong>Preparing the campus</strong><small>Loading the interactive 3D guide</small></span>
                    </div>
                    <div class="model-label" id="modelLabel">ACLC Tacloban Campus</div>
                </div>
                <p class="model-navigation-status" id="modelNavigationStatus" role="status" aria-live="polite">Open an event or select a room marker to explore.</p>
            </section>

            <aside class="dashboard-campus-events" aria-label="Approved campus events">
                <div class="dashboard-campus-events-heading">
                    <div>
                        <p class="dashboard-campus-eyebrow">On the campus map</p>
                        <h3>Scheduled events</h3>
                    </div>
                    <div class="dashboard-campus-month-nav">
                        <button id="dashboardCampusPrevious" type="button" aria-label="Previous month"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
                        <strong id="dashboardCampusMonth" aria-live="polite"></strong>
                        <button id="dashboardCampusNext" type="button" aria-label="Next month"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="dashboard-campus-event-list" id="dashboardCampusEventList" aria-live="polite">
                    <p>Select a month to view approved events.</p>
                </div>
                <div class="dashboard-campus-event-detail" id="dashboardCampusEventDetail" aria-live="polite">
                    <strong>Choose an event</strong>
                    <p>Select an event or a room marker to see its schedule and location.</p>
                </div>
            </aside>
        </div>
    </section>
</div>
