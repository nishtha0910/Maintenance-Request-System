document.getElementById("delete-request").addEventListener("click", async function () {
                const title = document.getElementById("request-heading").textContent.trim();
                if (!window.confirm("Permanently delete request #" + this.dataset.id + " (" + title + ") and its comments?")) return;

                this.disabled = true;
                const error = document.getElementById("delete-error");
                error.textContent = "";
                try {
                    const response = await fetch("api/delete_request.php?id=" + this.dataset.id, {
                        method: "DELETE",
                        headers: {"X-CSRF-Token": this.dataset.token}
                    });
                    const result = await response.json();
                    if (!response.ok || result.request_id !== Number(this.dataset.id)) {
                        throw new Error(result.error || "Deletion could not be confirmed. Refresh the page to check.");
                    }
                    window.location.assign("admin_dashboard.php");
                } catch (problem) {
                    error.textContent = problem.message;
                    this.disabled = false;
                }
            });
