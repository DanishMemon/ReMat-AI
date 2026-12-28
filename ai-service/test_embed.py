import unittest

from fastapi.testclient import TestClient

from app import EXPECTED_DIMENSIONS, MAX_TEXT_LENGTH, app


class EmbeddingServiceTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.client = TestClient(app)
        cls.client.__enter__()

    @classmethod
    def tearDownClass(cls) -> None:
        cls.client.__exit__(None, None, None)

    def test_health_reports_configured_dimensions(self) -> None:
        response = self.client.get("/health")
        payload = response.json()

        self.assertEqual(response.status_code, 200)
        self.assertEqual(payload["status"], "ok")
        self.assertEqual(payload["dimensions"], EXPECTED_DIMENSIONS)
        self.assertEqual(payload["model"], "sentence-transformers/all-MiniLM-L6-v2")

    def test_embed_returns_normalized_vectors_of_expected_size(self) -> None:
        response = self.client.post("/embed", json={"texts": ["surplus cotton fabric"]})
        payload = response.json()
        vector = payload["embeddings"][0]
        norm = sum(value * value for value in vector) ** 0.5

        self.assertEqual(response.status_code, 200)
        self.assertEqual(payload["dimensions"], EXPECTED_DIMENSIONS)
        self.assertEqual(len(vector), EXPECTED_DIMENSIONS)
        self.assertAlmostEqual(norm, 1.0, places=5)

    def test_embed_rejects_empty_and_overlong_text(self) -> None:
        empty = self.client.post("/embed", json={"texts": ["   "]})
        overlong = self.client.post("/embed", json={"texts": ["a" * (MAX_TEXT_LENGTH + 1)]})

        self.assertEqual(empty.status_code, 422)
        self.assertEqual(overlong.status_code, 422)

    def test_judge_endpoint_is_removed(self) -> None:
        response = self.client.post("/judge", json={"pairs": []})
        self.assertEqual(response.status_code, 404)


if __name__ == "__main__":
    unittest.main()
