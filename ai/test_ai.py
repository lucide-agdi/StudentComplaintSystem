import requests
import json

def test():
    url = 'http://127.0.0.1:5000/predict'
    samples = [
        "The internet in the hostel is not working since morning",
        "I need a refund for my tuition fee as I overpaid",
        "The library doesn't have the latest research journals for my thesis",
        "The food in the cafeteria made me sick",
        "I have a suggestion for improving the computer lab"
    ]
    
    print("Testing Gemini AI API predictions...")
    print("-" * 50)
    for s in samples:
        try:
            response = requests.post(url, json={"text": s}, timeout=10)
            if response.status_code == 200:
                res = response.json()
                print(f"Text: {s}")
                print(f"Category: {res['category']}")
                print(f"Urgency:  {res['urgency']}")
                print(f"Reason:   {res.get('reason', 'N/A')}")
                print(f"Conf:     {res['confidence']}")
                print("-" * 50)
            else:
                print(f"Error for '{s}': {response.status_code} - {response.text}")
        except Exception as e:
            print(f"Could not connect to API: {e}")
            break

if __name__ == "__main__":
    test()
