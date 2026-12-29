#include <bits/stdc++.h>
#define name "EVALRPN"

using namespace std;

void load()
{
    cin.tie(0)->sync_with_stdio(0);
    if (fopen(name".inp", "r")) {
        freopen(name".inp", "r", stdin);
        freopen(name".out", "w", stdout);
    }
}

const int MAX = 1e5 + 5;

int n;
string a[MAX];

void input()
{
    cin >> n;
    for (int i = 1; i <= n; i++) cin >> a[i];
}

void solve()
{
    stack<long long> st;
    for (int i = 1; i <= n; i++) {
        if (a[i][0] >= '0' && a[i][0] <= '9') {
            st.push(stoll(a[i]));
        }
        else {
            long long num1 = st.top();
            st.pop();
            long long num2 = st.top();
            st.pop();

            if (a[i] == "+") st.push(num2 + num1);
            else if (a[i] == "-") st.push(num2 - num1);
            else if (a[i] == "*") st.push(num2 * num1);
            else if (a[i] == "/") st.push(num2 / num1);
        }
    }

    cout << st.top();
}

int main()
{
    load();
    input();
    solve();
    return 0;
}
