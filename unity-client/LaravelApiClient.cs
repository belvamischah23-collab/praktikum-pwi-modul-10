using System;
using System.Collections;
using System.Collections.Generic;
using System.Text;
using UnityEngine;
using UnityEngine.Networking;

namespace Mediclash.Api
{
    /// <summary>
    /// Client penghubung Unity ke REST API Laravel (Sanctum, Cards, Story Autosave, Battle & Reconnect).
    /// Pasang script ini pada GameObject persisten (DontDestroyOnLoad) di scene awal Unity.
    /// </summary>
    public class LaravelApiClient : MonoBehaviour
    {
        [Header("Konfigurasi Server Laravel")]
        [SerializeField] private string baseUrl = "http://127.0.0.1:8000/api";

        private const string TokenPrefsKey = "mediclash_sanctum_token";
        public string AuthToken { get; private set; }
        public int ActiveBattleId { get; set; }

        private void Awake()
        {
            AuthToken = PlayerPrefs.GetString(TokenPrefsKey, string.Empty);
        }

        public bool IsLoggedIn => !string.IsNullOrEmpty(AuthToken);

        public void SetToken(string token)
        {
            AuthToken = token ?? string.Empty;
            if (string.IsNullOrEmpty(AuthToken))
                PlayerPrefs.DeleteKey(TokenPrefsKey);
            else
                PlayerPrefs.SetString(TokenPrefsKey, AuthToken);

            PlayerPrefs.Save();
        }

        // ============================================================
        // 1. AUTH (SANCTUM)
        // ============================================================

        public void Register(string username, string password, Action<AuthPayload> onSuccess, Action<string> onError = null)
        {
            var body = new AuthRequest { username = username, password = password };
            StartCoroutine(SendRequest<ApiResponse<AuthPayload>>(
                "POST", "/auth/register", JsonUtility.ToJson(body), false,
                res =>
                {
                    SetToken(res.data.token);
                    onSuccess?.Invoke(res.data);
                },
                onError
            ));
        }

        public void Login(string username, string password, Action<AuthPayload> onSuccess, Action<string> onError = null)
        {
            var body = new AuthRequest { username = username, password = password };
            StartCoroutine(SendRequest<ApiResponse<AuthPayload>>(
                "POST", "/auth/login", JsonUtility.ToJson(body), false,
                res =>
                {
                    SetToken(res.data.token);
                    onSuccess?.Invoke(res.data);
                },
                onError
            ));
        }

        public void Logout(Action onSuccess = null, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<object>>(
                "POST", "/auth/logout", "{}", true,
                _ =>
                {
                    SetToken(string.Empty);
                    ActiveBattleId = 0;
                    onSuccess?.Invoke();
                },
                onError
            ));
        }

        // ============================================================
        // 2. MASTER CARDS & LEADERBOARD
        // ============================================================

        public void GetCards(Action<List<CardData>> onSuccess, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiListResponse<CardData>>(
                "GET", "/cards?active=1", null, false,
                res => onSuccess?.Invoke(res.data),
                onError
            ));
        }

        public void GetLeaderboard(Action<List<PlayerData>> onSuccess, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiListResponse<PlayerData>>(
                "GET", "/leaderboard", null, false,
                res => onSuccess?.Invoke(res.data),
                onError
            ));
        }

        // ============================================================
        // 3. STORY PROGRESS AUTOSAVE
        // ============================================================

        public void GetStoryProgress(Action<StoryProgressData> onSuccess, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<StoryProgressData>>(
                "GET", "/story/progress", null, true,
                res => onSuccess?.Invoke(res.data),
                onError
            ));
        }

        public void AutosaveStory(StoryAutosaveRequest payload, Action<StoryProgressData> onSuccess = null, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<StoryProgressData>>(
                "POST", "/story/autosave", JsonUtility.ToJson(payload), true,
                res => onSuccess?.Invoke(res.data),
                onError
            ));
        }

        // ============================================================
        // 4. BATTLE, HIT LOG, CHECKPOINT, DISCONNECT & RECONNECT
        // ============================================================

        public void StartBattle(StartBattleRequest payload, Action<BattleData> onSuccess, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<BattleData>>(
                "POST", "/battles", JsonUtility.ToJson(payload), true,
                res =>
                {
                    ActiveBattleId = res.data.id;
                    onSuccess?.Invoke(res.data);
                },
                onError
            ));
        }

        public void GetActiveBattle(Action<BattleData> onSuccess, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<BattleData>>(
                "GET", "/battles/active", null, true,
                res =>
                {
                    if (res.data != null && res.data.id > 0)
                        ActiveBattleId = res.data.id;
                    onSuccess?.Invoke(res.data);
                },
                onError
            ));
        }

        public void RecordHit(int battleId, RecordHitRequest payload, Action<RecordHitPayload> onSuccess = null, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<RecordHitPayload>>(
                "POST", $"/battles/{battleId}/hits", JsonUtility.ToJson(payload), true,
                res => onSuccess?.Invoke(res.data),
                onError
            ));
        }

        public void SendDisconnect(int battleId, DisconnectRequest payload, Action<BattleData> onSuccess = null, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<BattleData>>(
                "POST", $"/battles/{battleId}/disconnect", JsonUtility.ToJson(payload), true,
                res => onSuccess?.Invoke(res.data),
                onError
            ));
        }

        public void ReconnectBattle(int battleId, Action<BattleData> onSuccess, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<BattleData>>(
                "POST", $"/battles/{battleId}/reconnect", "{}", true,
                res =>
                {
                    ActiveBattleId = res.data.id;
                    onSuccess?.Invoke(res.data);
                },
                onError
            ));
        }

        public void FinishBattle(int battleId, FinishBattleRequest payload, Action<BattleData> onSuccess = null, Action<string> onError = null)
        {
            StartCoroutine(SendRequest<ApiResponse<BattleData>>(
                "POST", $"/battles/{battleId}/finish", JsonUtility.ToJson(payload), true,
                res =>
                {
                    if (ActiveBattleId == battleId) ActiveBattleId = 0;
                    onSuccess?.Invoke(res.data);
                },
                onError
            ));
        }

        // ============================================================
        // 5. DETEKSI KELUAR / PAUSE OTOMATIS DI UNITY
        // ============================================================

        private void OnApplicationPause(bool pauseStatus)
        {
            if (pauseStatus && IsLoggedIn && ActiveBattleId > 0)
            {
                SendDisconnect(ActiveBattleId, new DisconnectRequest { reason = "app_paused" });
            }
        }

        private void OnApplicationQuit()
        {
            if (IsLoggedIn && ActiveBattleId > 0)
            {
                SendDisconnect(ActiveBattleId, new DisconnectRequest { reason = "app_quit" });
            }
        }

        // ============================================================
        // HTTP HELPER
        // ============================================================

        private IEnumerator SendRequest<T>(
            string method,
            string endpoint,
            string jsonBody,
            bool requireAuth,
            Action<T> onSuccess,
            Action<string> onError)
        {
            string url = baseUrl.TrimEnd('/') + endpoint;
            using var request = new UnityWebRequest(url, method);

            if (!string.IsNullOrEmpty(jsonBody))
            {
                byte[] bodyRaw = Encoding.UTF8.GetBytes(jsonBody);
                request.uploadHandler = new UploadHandlerRaw(bodyRaw);
            }

            request.downloadHandler = new DownloadHandlerBuffer();
            request.SetRequestHeader("Accept", "application/json");
            request.SetRequestHeader("Content-Type", "application/json");

            if (requireAuth && !string.IsNullOrEmpty(AuthToken))
            {
                request.SetRequestHeader("Authorization", "Bearer " + AuthToken);
            }

            yield return request.SendWebRequest();

            if (request.result != UnityWebRequest.Result.Success)
            {
                string errText = !string.IsNullOrEmpty(request.downloadHandler.text)
                    ? request.downloadHandler.text
                    : request.error;
                onError?.Invoke(errText);
                yield break;
            }

            T parsed = JsonUtility.FromJson<T>(request.downloadHandler.text);
            onSuccess?.Invoke(parsed);
        }
    }
}
